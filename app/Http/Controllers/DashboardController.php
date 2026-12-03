<?php

namespace App\Http\Controllers;

use App\Models\ScheduleAssignment;
use App\Models\Staff;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $date = today()->toDateString();

        $assignments = ScheduleAssignment::with(['staff', 'location', 'shift'])
            ->whereDate('schedule_date', $date)
            ->whereIn('status', ['draft', 'published'])
            ->orderBy('location_id')
            ->orderBy('shift_id')
            ->orderBy('id')
            ->get();

        return view('dashboard.index', [
            'date' => $date,
            'staffCount' => Staff::where('is_active', true)->count(),
            'availableCount' => DB::table('availabilities')->whereDate('date', $date)->where('status', 'available')->count(),
            'assignmentCount' => $assignments->count(),
            'draftCount' => $assignments->where('status', 'draft')->count(),
            'requiredCount' => DB::table('shift_requirements')->where('required_count', '>', 0)->sum('required_count'),
            'assignments' => $assignments,
        ]);
    }
}
