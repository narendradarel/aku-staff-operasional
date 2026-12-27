<?php

namespace App\Http\Controllers;

use App\Models\ScheduleAssignment;
use App\Models\WorkLocation;
use App\Services\ShiftDurationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class ReportController extends Controller
{
    private function buildReportData(
        Request $request,
        ShiftDurationService $durationService
    ): array
    {
        // Memastikan hanya admin yang dapat melihat laporan
        abort_unless($request->user()?->role === 'admin', 403);

        // Validasi filter dan pencarian
        $filters = Validator::make([
            'start_date' => $request->query(
                'start_date',
                today()->startOfMonth()->toDateString()
            ),
            'end_date' => $request->query(
                'end_date',
                today()->endOfMonth()->toDateString()
            ),
            'location_id' => $request->query('location_id'),
            'status' => $request->query('status', 'published'),
            'q' => $request->query('q'),
        ], [
            'start_date' => [
                'required',
                'date_format:Y-m-d',
            ],
            'end_date' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:start_date',
            ],
            'location_id' => [
                'nullable',
                'integer',
                'exists:work_locations,id',
            ],
            'status' => [
                'required',
                'in:published,draft,all',
            ],
            'q' => [
                'nullable',
                'string',
                'max:100',
            ],
        ])->validate();

        $startDate = $filters['start_date'];
        $endDate = $filters['end_date'];
        $locationId = $filters['location_id'] ?? '';
        $status = $filters['status'];
        $q = trim($filters['q'] ?? '');

        // Mengambil penugasan berdasarkan filter
        $assignments = ScheduleAssignment::with([
            'location',
            'shift',
            'staff',
            'batch',
        ])

            // Filter tanggal kompatibel MySQL dan SQLite
            ->whereDate(
                'schedule_date',
                '>=',
                $startDate
            )
            ->whereDate(
                'schedule_date',
                '<=',
                $endDate
            )

            // Filter lokasi
            ->when(
                $locationId !== '',
                fn ($query) => $query->where(
                    'location_id',
                    $locationId
                )
            )

            // Filter status jadwal
            ->when(
                $status !== 'all',
                fn ($query) => $query->where(
                    'status',
                    $status
                ),
                fn ($query) => $query->whereIn(
                    'status',
                    ['draft', 'published']
                )
            )

            // Pencarian nama atau kode staf
            ->when($q !== '', function ($query) use ($q) {
                $query->whereHas(
                    'staff',
                    function ($staffQuery) use ($q) {

                        $staffQuery->where(
                            function ($search) use ($q) {

                                $search
                                    ->where(
                                        'name',
                                        'like',
                                        '%' . $q . '%'
                                    )
                                    ->orWhere(
                                        'code',
                                        'like',
                                        '%' . $q . '%'
                                    );

                            }
                        );

                    }
                );
            })

            ->orderBy('schedule_date')
            ->orderBy('location_id')
            ->orderBy('shift_id')
            ->orderBy('id')
            ->get();

        // Menghitung durasi setiap penugasan
        $durationHours = [];

        foreach ($assignments as $item) {

            $durationHours[$item->id] = $item->shift
                ? $durationService->calculate($item->shift)
                : 0;

        }

        // Menghitung ringkasan seluruh hasil filter
        $totalShifts = $assignments->count();

        $totalHours = array_sum($durationHours);

        // Rekapitulasi beban kerja setiap staf
        $staffSummary = $assignments
            ->groupBy('staff_id')
            ->map(function ($rows) use ($durationHours) {

                return [

                    'staff' => $rows->first()->staff,

                    'shift_count' => $rows->count(),

                    'total_hours' => $rows->sum(
                        fn ($row) => $durationHours[$row->id]
                    ),

                    'locations' => $rows
                        ->pluck('location.name')
                        ->filter()
                        ->unique()
                        ->implode(', '),

                ];

            })
            ->sortBy([
                ['shift_count', 'desc'],
                ['staff.name', 'asc'],
                ['staff.id', 'asc'],
            ])
            ->values();

        // Rekapitulasi berdasarkan lokasi kerja
        $locationSummary = $assignments
            ->groupBy('location_id')
            ->map(function ($rows) use ($durationHours) {

                return [

                    'location' => $rows->first()->location,

                    'shift_count' => $rows->count(),

                    'total_hours' => $rows->sum(
                        fn ($row) => $durationHours[$row->id]
                    ),

                    'unique_staff' => $rows
                        ->pluck('staff_id')
                        ->unique()
                        ->count(),

                ];

            })
            ->values();

        // Daftar lokasi untuk filter laporan
        $locations = WorkLocation::orderBy('name')->get();

        $selectedLocation = $locationId !== ''
            ? $locations->firstWhere('id', (int) $locationId)
            : null;

        return compact(
            'startDate',
            'endDate',
            'locationId',
            'status',
            'q',
            'assignments',
            'durationHours',
            'totalShifts',
            'totalHours',
            'staffSummary',
            'locationSummary',
            'locations',
            'selectedLocation'
        );
    }

    // Menampilkan halaman laporan dengan pagination
    public function index(
        Request $request,
        ShiftDurationService $durationService
    ): View
    {
        $data = $this->buildReportData(
            $request,
            $durationService
        );

        $perPage = 10;

        $staffSummary = $data['staffSummary'];

        $lastPage = max(
            1,
            (int) ceil($staffSummary->count() / $perPage)
        );

        $currentPage = min(
            $lastPage,
            max(
                1,
                LengthAwarePaginator::resolveCurrentPage(
                    'staff_page'
                )
            )
        );

        // Pagination khusus tabel rekapitulasi staf
        $staffPage = new LengthAwarePaginator(

            $staffSummary
                ->forPage($currentPage, $perPage)
                ->values(),

            $staffSummary->count(),

            $perPage,

            $currentPage,

            [
                'path' => $request->url(),
                'pageName' => 'staff_page',
                'query' => $request->except('staff_page'),
            ]

        );

        $data['staffPage'] = $staffPage;

        return view('reports.index', $data);
    }

    // Mengunduh laporan formal dalam format PDF (bukan cetak halaman web)
    public function pdf(
        Request $request,
        ShiftDurationService $durationService
    ) {
        $data = $this->buildReportData($request, $durationService);
        $data['documentLogo'] = 'data:image/png;base64,' . base64_encode(file_get_contents(public_path('images/Artha.png')));

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('reports.pdf', $data)
            ->setPaper('a4', 'portrait')
            ->download("laporan-penjadwalan-{$data['startDate']}-sd-{$data['endDate']}.pdf");
    }

    // Mencetak seluruh hasil filter tanpa pagination
    public function print(
        Request $request,
        ShiftDurationService $durationService
    ): View
    {
        return view(
            'reports.print',
            $this->buildReportData(
                $request,
                $durationService
            )
        );
    }
}
