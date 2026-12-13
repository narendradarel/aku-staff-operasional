<?php

namespace App\Http\Controllers;

use App\Models\Availability;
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
    public function index(Request $request, SchedulingService $scheduler): View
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
        $scheduleSlots = [];
        $shortageSlots = [];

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

            $requirements = ShiftRequirement::with(['location', 'shift'])
                ->where('required_count', '>', 0)
                ->whereHas('location', fn ($q) => $q->where('is_active', true))
                ->whereHas('shift', fn ($q) => $q->where('is_active', true))
                ->get();

            $dates = collect(CarbonPeriod::create($selectedBatch->start_date, $selectedBatch->end_date))
                ->map(fn ($date) => $date->toDateString())
                ->when($filterDate !== '', fn ($dates) => $dates->filter(fn ($date) => $date === $filterDate))
                ->values();

            $counts = $selectedBatch->assignments
                ->groupBy(fn ($assignment) => "{$assignment->schedule_date->toDateString()}-{$assignment->location_id}-{$assignment->shift_id}")
                ->map->count();
            $assignmentsBySlot = $selectedBatch->assignments
                ->groupBy(fn ($assignment) => "{$assignment->schedule_date->toDateString()}-{$assignment->location_id}-{$assignment->shift_id}");

            foreach ($dates as $date) {
                foreach ($requirements->when($filterLocation !== '', fn ($requirements) => $requirements->where('location_id', $filterLocation)) as $requirement) {
                    $key = "{$date}-{$requirement->location_id}-{$requirement->shift_id}";
                    $assigned = (int) ($counts->get($key) ?? 0);
                    $shortage = max(0, (int) $requirement->required_count - $assigned);
                    $scheduleSlots[] = [
                        'date' => $date,
                        'location_id' => $requirement->location_id,
                        'location' => $requirement->location->name,
                        'shift_id' => $requirement->shift_id,
                        'shift' => $requirement->shift->name,
                        'start_time' => substr($requirement->shift->start_time, 0, 5),
                        'end_time' => substr($requirement->shift->end_time, 0, 5),
                        'required' => (int) $requirement->required_count,
                        'assigned' => $assigned,
                        'shortage' => $shortage,
                        'assignments' => $assignmentsBySlot->get($key, collect()),
                    ];

                    if ($shortage > 0) {
                        $shortageSlots[] = collect($scheduleSlots[array_key_last($scheduleSlots)])
                            ->except('assignments')
                            ->all();
                    }
                }
            }
        }

        $locations = WorkLocation::where('is_active', true)->orderBy('name')->get();
        $shifts = Shift::where('is_active', true)->orderBy('start_time')->get();
        $staffList = Staff::where('is_active', true)->orderBy('name')->get();
        $candidateSlots = [];

        foreach ($shortageSlots as $slot) {
            $slotKey = "{$slot['date']}-{$slot['location_id']}-{$slot['shift_id']}";
            $slotAvailability = Availability::whereDate('date', $slot['date'])->get()->keyBy('staff_id');
            $candidateSlots[$slotKey] = $staffList->map(function ($staff) use ($slot, $slotAvailability, $scheduler, $shifts) {
                $record = $slotAvailability->get($staff->id);
                $conflict = $scheduler->hasOverlap($staff->id, $slot['date'], $shifts->find($slot['shift_id']));

                return [
                    'id' => $staff->id,
                    'code' => $staff->code,
                    'name' => $staff->name,
                    'status' => $record?->status ?? 'unknown',
                    'note' => $record?->notes,
                    'conflict' => $conflict,
                ];
            })->sortBy(fn ($staff) => [
                $staff['conflict'] ? 1 : 0,
                $staff['status'] === 'available' ? 0 : 1,
                $staff['name'],
            ])->values()->all();
        }

        return view('schedules.index', compact(
            'batches',
            'selectedBatch',
            'assignments',
            'requiredTotal',
            'locations',
            'shifts',
            'staffList',
            'filterDate',
            'filterLocation',
            'scheduleSlots',
            'shortageSlots',
            'candidateSlots'
        ));
    }

    public function assignStaff(
        Request $request,
        ScheduleBatch $batch,
        SchedulingService $scheduler
    ): RedirectResponse {
        $data = $request->validate([
            'schedule_date' => ['required', 'date_format:Y-m-d'],
            'location_id' => ['required', 'exists:work_locations,id'],
            'shift_id' => ['required', 'exists:shifts,id'],
            'staff_id' => ['required', 'exists:staff,id'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        if ($data['schedule_date'] < $batch->start_date->toDateString() || $data['schedule_date'] > $batch->end_date->toDateString()) {
            return back()->withErrors(['schedule_date' => 'Tanggal penempatan berada di luar periode batch.']);
        }

        $staff = Staff::where('is_active', true)->findOrFail($data['staff_id']);
        $shift = Shift::where('is_active', true)->findOrFail($data['shift_id']);

        if ($scheduler->hasOverlap($staff->id, $data['schedule_date'], $shift)) {
            return back()->withErrors([
                'staff_id' => "Staf {$staff->name} sudah memiliki jadwal lain yang bentrok pada tanggal tersebut.",
            ]);
        }

        $assignment = $batch->assignments()->create([
            ...$data,
            'status' => $batch->status,
            'published_at' => $batch->status === 'published' ? now() : null,
            'published_by' => $batch->status === 'published' ? $request->user()->id : null,
        ]);

        $batch->increment('created_count');
        $batch->decrement('shortage_count');

        return back()->with('success', "{$staff->name} berhasil ditempatkan pada {$shift->name}.");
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
