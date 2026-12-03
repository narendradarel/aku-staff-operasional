<?php

namespace App\Http\Controllers;

use App\Models\ScheduleAssignment;
use App\Models\WorkLocation;
use App\Services\ShiftDurationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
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

        // Validasi filter laporan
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
        ], [
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:start_date'
            ],
            'location_id' => [
                'nullable',
                'integer',
                'exists:work_locations,id'
            ],
            'status' => ['required', 'in:published,draft,all'],
        ])->validate();

        $startDate = $filters['start_date'];
        $endDate = $filters['end_date'];
        $locationId = $filters['location_id'] ?? '';
        $status = $filters['status'];

        // Mengambil data penugasan berdasarkan filter
        $assignments = ScheduleAssignment::with([
            'location',
            'shift',
            'staff',
            'batch'
        ])
            ->whereBetween('schedule_date', [
                $startDate,
                $endDate
            ])
            ->when(
                $locationId !== '',
                fn ($query) => $query->where(
                    'location_id',
                    $locationId
                )
            )
            ->when(
                $status !== 'all',
                fn ($query) => $query->where('status', $status),
                fn ($query) => $query->whereIn(
                    'status',
                    ['draft', 'published']
                )
            )
            ->orderBy('schedule_date')
            ->orderBy('location_id')
            ->orderBy('shift_id')
            ->get();

        // Menghitung durasi setiap penugasan
        $durationHours = [];

        foreach ($assignments as $item) {
            $durationHours[$item->id] = $item->shift
                ? $durationService->calculate($item->shift)
                : 0;
        }

        // Menghitung total penugasan dan jam kerja
        $totalShifts = $assignments->count();
        $totalHours = array_sum($durationHours);

        // Rekapitulasi beban kerja per staf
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
            ->sortByDesc('shift_count')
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

    // Menampilkan halaman laporan
    public function index(
        Request $request,
        ShiftDurationService $durationService
    ): View
    {
        return view(
            'reports.index',
            $this->buildReportData($request, $durationService)
        );
    }

    // Menampilkan halaman cetak laporan
    public function print(
        Request $request,
        ShiftDurationService $durationService
    ): View
    {
        return view(
            'reports.print',
            $this->buildReportData($request, $durationService)
        );
    }
}
