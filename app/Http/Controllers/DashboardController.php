<?php

namespace App\Http\Controllers;

use App\Models\Availability;
use App\Models\ScheduleAssignment;
use App\Models\ShiftRequirement;
use App\Models\Staff;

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
            'availableCount' => Availability::availableOn($date)
                ->whereHas('staff', fn ($query) => $query->where('is_active', true))
                ->count(),
            'assignmentCount' => $assignments->count(),
            'draftCount' => $assignments->where('status', 'draft')->count(),
            'requiredCount' => ShiftRequirement::whereHas('location', fn ($query) => $query->where('is_active', true))
                ->whereHas('shift', fn ($query) => $query->where('is_active', true))
                ->sum('required_count'),
            'assignments' => $assignments,
        ]);
    }
}
