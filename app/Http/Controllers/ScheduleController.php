<?php

namespace App\Http\Controllers;

use App\Models\ScheduleAssignment;
use App\Models\ScheduleBatch;
use App\Models\Shift;
use App\Models\ShiftRequirement;
use App\Models\Staff;
use App\Models\WorkLocation;
use App\Services\SchedulingService;
use Carbon\CarbonPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function index(Request $request): View
    {
        $batches = ScheduleBatch::withCount('assignments')
            ->latest()
            ->get();

        $selectedBatchId = $request->query('batch_id') ?? $batches->first()?->id;
        $selectedBatch = $selectedBatchId
            ? ScheduleBatch::with(['assignments.location', 'assignments.shift', 'assignments.staff'])->find($selectedBatchId)
            : null;

        $filterDate = $request->query('date', '');
        $filterLocation = $request->query('location_id', '');

        $assignments = collect();
        $requiredTotal = 0;

        if ($selectedBatch) {
            $assignments = $selectedBatch->assignments()
                ->with(['location', 'shift', 'staff'])
                ->when($filterDate !== '', fn ($q) => $q->whereDate('schedule_date', $filterDate))
                ->when($filterLocation !== '', fn ($q) => $q->where('location_id', $filterLocation))
                ->orderBy('schedule_date')
                ->orderBy('location_id')
                ->orderBy('shift_id')
                ->get();

            $daysCount = CarbonPeriod::create($selectedBatch->start_date, $selectedBatch->end_date)->count();
            $dailyNeed = (int) ShiftRequirement::whereHas('location', fn ($q) => $q->where('is_active', true))
                ->whereHas('shift', fn ($q) => $q->where('is_active', true))
                ->sum('required_count');
            $requiredTotal = $daysCount * $dailyNeed;
        }

        $locations = WorkLocation::where('is_active', true)->orderBy('name')->get();
        $shifts = Shift::where('is_active', true)->orderBy('start_time')->get();
        $staffList = Staff::where('is_active', true)->orderBy('name')->get();

        return view('schedules.index', compact(
            'batches',
            'selectedBatch',
            'assignments',
            'requiredTotal',
            'locations',
            'shifts',
            'staffList',
            'filterDate',
            'filterLocation'
        ));
    }

    public function storeBatch(Request $request, SchedulingService $scheduler): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ]);

        $batch = ScheduleBatch::create([
            'title' => $data['title'],
            'schedule_date' => $data['start_date'],
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'status' => 'draft',
            'created_by' => $request->user()->id,
            'generated_by' => $request->user()->id,
        ]);

        $result = $scheduler->generateForBatch($batch);

        return $this->redirectWithGenerationResult($batch, $result, 'Batch jadwal dibuat');
    }

    public function regenerate(ScheduleBatch $batch, SchedulingService $scheduler): RedirectResponse
    {
        if ($batch->status !== 'draft') {
            return back()->withErrors(['batch' => 'Hanya batch berstatus draft yang dapat di-generate ulang.']);
        }

        $result = $scheduler->generateForBatch($batch);

        return $this->redirectWithGenerationResult($batch, $result, 'Jadwal berhasil disusun ulang');
    }

    public function updateAssignment(
        Request $request,
        ScheduleAssignment $assignment,
        SchedulingService $scheduler
    ): RedirectResponse {
        $data = $request->validate([
            'staff_id' => ['required', 'exists:staff,id'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $staff = Staff::findOrFail($data['staff_id']);

        if ($scheduler->hasOverlap(
            $staff->id,
            $assignment->schedule_date->toDateString(),
            $assignment->shift,
            $assignment->id
        )) {
            return back()->withErrors([
                'staff_id' => "Staf {$staff->name} sudah memiliki jadwal lain yang bentrok pada tanggal tersebut.",
            ]);
        }

        $assignment->update([
            'staff_id' => $staff->id,
            'notes' => $data['notes'] ?? null,
        ]);

        return back()->with('success', 'Penugasan staf berhasil diperbarui.');
    }

    public function publish(Request $request, ScheduleBatch $batch): RedirectResponse
    {
        if ($batch->assignments()->count() === 0) {
            return back()->withErrors(['batch' => 'Tidak dapat mempublikasikan batch yang belum memiliki penugasan.']);
        }

        DB::transaction(function () use ($request, $batch) {
            $now = now();

            $batch->update([
                'status' => 'published',
                'published_at' => $now,
            ]);

            $batch->assignments()->update([
                'status' => 'published',
                'published_at' => $now,
                'published_by' => $request->user()->id,
            ]);
        });

        return back()->with('success', 'Batch jadwal berhasil dipublikasikan ke Portal Staf.');
    }

    public function print(Request $request): View
    {
        $date = $request->validate(['date' => ['nullable', 'date_format:Y-m-d']])['date']
            ?? today()->toDateString();

        $assignments = ScheduleAssignment::with(['location', 'shift', 'staff', 'batch'])
            ->whereDate('schedule_date', $date)
            ->whereIn('status', ['draft', 'published'])
            ->orderBy('location_id')
            ->orderBy('shift_id')
            ->get();

        return view('schedules.print', compact('date', 'assignments'));
    }

    private function redirectWithGenerationResult(ScheduleBatch $batch, array $result, string $prefix): RedirectResponse
    {
        $redirect = redirect()
            ->route('schedules.index', ['batch_id' => $batch->id])
            ->with('success', "{$prefix} ({$result['created']} dari {$result['required']} slot terisi).");

        if (!empty($result['shortages'])) {
            $redirect->with('shortages', $result['shortages']);
        }

        return $redirect;
    }
}
