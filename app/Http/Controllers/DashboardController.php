<?php
namespace App\Http\Controllers;

use App\Models\Staff;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $date = today()->toDateString();

        return view('dashboard.index', [
            'date' => $date,
            'staffCount' => Staff::where('is_active', true)->count(),
            'availableCount' => DB::table('availabilities')->whereDate('date', $date)->where('status', 'available')->count(),
            'assignmentCount' => DB::table('schedule_assignments')->whereDate('schedule_date', $date)->whereIn('status', ['draft', 'published'])->count(),
            'draftCount' => DB::table('schedule_assignments')->whereDate('schedule_date', $date)->where('status', 'draft')->count(),
            'requiredCount' => DB::table('shift_requirements')->where('required_count', '>', 0)->sum('required_count'),
            'assignments' => collect(),
        ]);
    }
}
