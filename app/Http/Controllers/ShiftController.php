<?php
namespace App\Http\Controllers;

use App\Models\Shift;
use App\Services\SchedulingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ShiftController extends Controller
{
    public function index()
    {
        return view('shifts.index', ['shifts' => Shift::orderBy('start_time')->get()]);
    }
    public function create()
    {
        return view('shifts.form', ['shift' => new Shift()]);
    }

    public function store(Request $request)
    {
        Shift::create($this->validated($request));
        return redirect()->route('shifts.index')->with('success', 'Shift ditambahkan.');
    }

    public function edit(Shift $shift)
    {
        $hasPublishedAssignments = $shift->assignments()->where('status', 'published')->exists();

        return view('shifts.form', compact('shift', 'hasPublishedAssignments'));
    }

    public function update(Request $request, Shift $shift, SchedulingService $scheduler)
    {
        $data = $this->validated($request, $shift);
        DB::transaction(function () use ($shift, $data, $scheduler) {
            // Jam shift lain juga dipakai untuk memeriksa bentrok.
            $shift = Shift::orderBy('id')->lockForUpdate()->get()->findOrFail($shift->id);
            $times = ['start_time' => $data['start_time'], 'end_time' => $data['end_time']];
            $changedTimes = array_filter(
                $times,
                fn ($time, $field) => $time !== substr($shift->{$field}, 0, 5),
                ARRAY_FILTER_USE_BOTH,
            );

            if ($changedTimes !== []) {
                if ($shift->assignments()->where('status', 'published')->exists()) {
                    throw ValidationException::withMessages([
                        'start_time' => 'Jam shift sudah dipakai pada jadwal terpublikasi. Tambahkan shift baru untuk memakai jam berbeda.',
                    ]);
                }

                $shift->fill($changedTimes);
                $drafts = $shift->assignments()->where('status', 'draft')->with('staff')->lazyById();

                foreach ($drafts as $assignment) {
                    $date = $assignment->schedule_date->toDateString();

                    if ($scheduler->hasOverlap($assignment->staff_id, $date, $shift, $assignment->id)) {
                        throw ValidationException::withMessages([
                            'start_time' => "Jam baru bentrok dengan penugasan lain untuk {$assignment->staff->name} pada {$date}. Tinjau draf penugasan terlebih dahulu.",
                        ]);
                    }
                }
            }

            $shift->update(['name' => $data['name'], 'is_active' => $data['is_active']]);
        }, 3);

        return redirect()->route('shifts.index')->with('success', 'Shift diperbarui.');
    }

    private function validated(Request $request, ?Shift $shift = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('shifts', 'name')->ignore($shift?->id)],
            'start_time' => ['required', 'date_format:H:i', 'different:end_time'],
            'end_time' => ['required', 'date_format:H:i', 'different:start_time'],
            'is_active' => ['required', 'boolean'],
        ]);
    }
}
