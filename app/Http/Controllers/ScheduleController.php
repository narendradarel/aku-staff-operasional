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
use Illuminate\Validation\ValidationException;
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
        $slotDates = collect($scheduleSlots)->pluck('date');
        $availabilityByDate = $slotDates->isEmpty() ? collect() : Availability::query()
            ->whereDate('date', '>=', $slotDates->min())
            ->whereDate('date', '<=', $slotDates->max())
            ->get()
            ->groupBy(fn (Availability $record) => $record->date->toDateString())
            ->map(fn ($records) => $records->keyBy('staff_id'));
        $replacementStaffByDate = $availabilityByDate->map(function ($records) use ($staffList) {
            return $staffList->filter(fn (Staff $staff) => $records->get($staff->id)?->status === 'available')
                ->map(fn (Staff $staff) => $staff->only(['id', 'code', 'name']))
                ->values();
        });

        foreach ($shortageSlots as $slot) {
            $slotKey = "{$slot['date']}-{$slot['location_id']}-{$slot['shift_id']}";
            $slotAvailability = $availabilityByDate->get($slot['date'], collect());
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
                ! $staff['conflict'] && $staff['status'] === 'available' ? 0 : 1,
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
            'replacementStaffByDate',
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
        if ($request->missing('staff_ids')) {
            $request->merge(['staff_ids' => [$request->input('staff_id')]]);
        }

        $data = $request->validate([
            'schedule_date' => ['required', 'date_format:Y-m-d'],
            'location_id' => ['required', 'exists:work_locations,id'],
            'shift_id' => ['required', 'exists:shifts,id'],
            'staff_ids' => ['required', 'array', 'list', 'min:1'],
            'staff_ids.*' => ['required', 'integer', 'distinct'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $message = DB::transaction(function () use ($request, $batch, $scheduler, $data) {
            $lockedBatch = ScheduleBatch::lockForUpdate()->findOrFail($batch->id);
            $date = $data['schedule_date'];

            if ($date < $lockedBatch->start_date->toDateString() || $date > $lockedBatch->end_date->toDateString()) {
                throw ValidationException::withMessages(['schedule_date' => 'Tanggal penempatan berada di luar periode jadwal.']);
            }

            $staff = Staff::whereKey($data['staff_ids'])
                ->where('is_active', true)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($staff->count() !== count($data['staff_ids'])) {
                throw ValidationException::withMessages(['staff_ids' => 'Pilih staf yang masih aktif dan terdaftar.']);
            }

            $shift = Shift::where('is_active', true)->findOrFail($data['shift_id']);
            $required = ShiftRequirement::where('location_id', $data['location_id'])
                ->where('shift_id', $shift->id)
                ->whereHas('location', fn ($query) => $query->where('is_active', true))
                ->value('required_count');
            $assigned = $lockedBatch->assignments()
                ->whereDate('schedule_date', $date)
                ->where('location_id', $data['location_id'])
                ->where('shift_id', $shift->id)
                ->count();
            $remaining = max(0, (int) $required - $assigned);

            if ($staff->count() > $remaining) {
                $message = $remaining === 0
                    ? 'Shift ini sudah penuh atau tidak memiliki kebutuhan staf.'
                    : "Shift ini hanya membutuhkan {$remaining} staf lagi.";

                throw ValidationException::withMessages(['staff_ids' => $message]);
            }

            $published = $lockedBatch->status === 'published';
            $assignmentData = [
                'schedule_date' => $date,
                'location_id' => $data['location_id'],
                'shift_id' => $shift->id,
                'notes' => $data['notes'] ?? null,
                'status' => $lockedBatch->status,
                'published_at' => $published ? now() : null,
                'published_by' => $published ? $request->user()->id : null,
            ];
            $assignments = [];
            $availableIds = Availability::availableOn($date)
                ->whereIn('staff_id', $staff->modelKeys())
                ->lockForUpdate()
                ->pluck('staff_id')
                ->flip();

            foreach ($staff as $person) {
                if (!$availableIds->has($person->id)) {
                    throw ValidationException::withMessages([
                        'staff_id' => "{$person->name} harus berstatus Tersedia pada tanggal {$date} untuk ditugaskan.",
                    ]);
                }

                if ($scheduler->hasOverlap($person->id, $date, $shift)) {
                    throw ValidationException::withMessages([
                        'staff_id' => "Staf {$person->name} sudah memiliki jadwal lain yang bentrok pada tanggal tersebut.",
                    ]);
                }

                $assignments[] = [...$assignmentData, 'staff_id' => $person->id];
            }

            $lockedBatch->assignments()->createMany($assignments);
            $lockedBatch->update([
                'created_count' => $lockedBatch->created_count + $staff->count(),
                'shortage_count' => max(0, $lockedBatch->shortage_count - $staff->count()),
            ]);

            $names = $staff->pluck('name')->join(', ', ' dan ');

            return "{$names} berhasil ditempatkan pada {$shift->name}.";
        }, 3);

        return back()->with('success', $message);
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

        return $this->redirectWithGenerationResult($batch, $result, 'Periode jadwal dibuat');
    }

    public function destroyBatch(ScheduleBatch $batch): RedirectResponse
    {
        DB::transaction(function () use ($batch) {
            $batchToDelete = ScheduleBatch::lockForUpdate()->findOrFail($batch->id);
            $batchToDelete->assignments()->delete();
            $batchToDelete->delete();
        });

        return redirect()->route('schedules.index')->with('success', "Periode jadwal \"{$batch->title}\" berhasil dihapus.");
    }

    public function regenerate(ScheduleBatch $batch, SchedulingService $scheduler): RedirectResponse
    {
        if ($batch->status !== 'draft') {
            return back()->withErrors(['batch' => 'Hanya jadwal berstatus draf yang dapat disusun ulang.']);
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

        DB::transaction(function () use ($assignment, $scheduler, $data) {
            $staff = Staff::lockForUpdate()->findOrFail($data['staff_id']);
            $assignment = ScheduleAssignment::lockForUpdate()->findOrFail($assignment->id);
            $date = $assignment->schedule_date->toDateString();
            $availability = Availability::availableOn($date)->where('staff_id', $staff->id)->lockForUpdate()->first();

            if (!$staff->is_active || !$availability) {
                throw ValidationException::withMessages([
                    'staff_id' => "{$staff->name} harus aktif dan berstatus Tersedia pada tanggal {$date} untuk ditugaskan.",
                ]);
            }

            if ($scheduler->hasOverlap($staff->id, $date, $assignment->shift, $assignment->id)) {
                throw ValidationException::withMessages([
                    'staff_id' => "Staf {$staff->name} sudah memiliki jadwal lain yang bentrok pada tanggal tersebut.",
                ]);
            }

            $assignment->update([
                'staff_id' => $staff->id,
                'notes' => $data['notes'] ?? null,
            ]);
        }, 3);

        return back()->with('success', 'Penugasan staf berhasil diperbarui.');
    }

    public function publish(Request $request, ScheduleBatch $batch): RedirectResponse
    {
        if ($batch->assignments()->count() === 0) {
            return back()->withErrors(['batch' => 'Tidak dapat mempublikasikan periode jadwal yang belum memiliki penugasan.']);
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

        return back()->with('success', 'Jadwal berhasil dipublikasikan ke Portal Staf.');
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
            ->with('success', "{$prefix} ({$result['created']} dari {$result['required']} posisi terisi).");

        if (!empty($result['shortages'])) {
            $redirect->with('shortages', $result['shortages']);
        }

        return $redirect;
    }
}
