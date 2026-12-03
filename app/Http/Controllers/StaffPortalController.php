<?php

namespace App\Http\Controllers;

use App\Models\Staff;
use App\Models\ScheduleAssignment;
use App\Services\ShiftDurationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class StaffPortalController extends Controller
{
    public function index(
        Request $request,
        ShiftDurationService $durationService
    ): View
    {
        $user = $request->user();

        // Memastikan hanya staf yang dapat mengakses portal
        abort_unless($user?->role === 'staff', 403);

        // Mengambil profil staf berdasarkan akun login
        $staff = $user->staff_id
            ? Staff::find($user->staff_id)
            : null;

        // Validasi filter rentang tanggal
        $filters = Validator::make([
            'start_date' => $request->query(
                'start_date',
                today()->startOfWeek()->toDateString()
            ),
            'end_date' => $request->query(
                'end_date',
                today()->addDays(14)->toDateString()
            ),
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
        ])->validate();

        $startDate = $filters['start_date'];
        $endDate = $filters['end_date'];

        $assignments = collect();
        $totalHours = 0;
        $durationHours = [];

        if ($staff) {

            // Mengambil jadwal resmi milik staf login
            $assignments = ScheduleAssignment::with([
                'location',
                'shift',
                'batch',
            ])
                ->where('staff_id', $staff->id)
                ->where('status', 'published')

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

                ->orderBy('schedule_date')
                ->orderBy('shift_id')
                ->orderBy('id')
                ->get();

            // Menghitung durasi setiap penugasan
            foreach ($assignments as $assignment) {

                $hours = $assignment->shift
                    ? $durationService->calculate(
                        $assignment->shift
                    )
                    : 0;

                $durationHours[$assignment->id] = $hours;

                $totalHours += $hours;
            }
        }

        return view('staff-portal.index', compact(
            'staff',
            'assignments',
            'totalHours',
            'durationHours',
            'startDate',
            'endDate'
        ));
    }
}
