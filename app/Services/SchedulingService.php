<?php

namespace App\Services;

use App\Models\Availability;
use App\Models\ScheduleAssignment;
use App\Models\ScheduleBatch;
use App\Models\Shift;
use App\Models\ShiftRequirement;
use App\Models\Staff;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;

class SchedulingService
{
    /**
     * Menghitung batas waktu awal dan akhir suatu shift (mendukung shift lintas tengah malam).
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function bounds(string $date, string $startTime, string $endTime): array
    {
        $start = CarbonImmutable::parse("{$date} {$startTime}");
        $end = CarbonImmutable::parse("{$date} {$endTime}");

        if ($end->lessThanOrEqualTo($start)) {
            $end = $end->addDay();
        }

        return [$start, $end];
    }

    /**
     * Memeriksa apakah staf memiliki jadwal lain yang bertabrakan secara waktu.
     */
    public function hasOverlap(
        int $staffId,
        string $date,
        Shift $shift,
        ?int $ignoreAssignmentId = null
    ): bool {
        [$targetStart, $targetEnd] = $this->bounds($date, $shift->start_time, $shift->end_time);
        $baseDate = CarbonImmutable::parse($date);

        $existing = ScheduleAssignment::with('shift')
            ->where('staff_id', $staffId)
            // Batas eksklusif menyertakan seluruh tanggal berikutnya, termasuk tanggal yang disimpan dengan jam.
            ->where('schedule_date', '>=', $baseDate->subDay()->toDateString())
            ->where('schedule_date', '<', $baseDate->addDays(2)->toDateString())
            ->whereIn('status', ['draft', 'published'])
            ->when($ignoreAssignmentId, fn ($q) => $q->where('id', '!=', $ignoreAssignmentId))
            ->get();

        foreach ($existing as $item) {
            if (!$item->shift) {
                continue;
            }

            [$existStart, $existEnd] = $this->bounds(
                $item->schedule_date->toDateString(),
                $item->shift->start_time,
                $item->shift->end_time
            );

            if ($targetStart->lessThan($existEnd) && $existStart->lessThan($targetEnd)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Menyusun penugasan shift otomatis untuk satu batch penjadwalan.
     *
     * @return array{created: int, required: int, shortages: array<int, string>}
     */
    public function generateForBatch(ScheduleBatch $batch): array
    {
        $requirements = ShiftRequirement::with(['location', 'shift'])
            ->where('required_count', '>', 0)
            ->whereHas('location', fn ($q) => $q->where('is_active', true))
            ->whereHas('shift', fn ($q) => $q->where('is_active', true))
            ->get();

        $activeStaff = Staff::where('is_active', true)->orderBy('name')->get();
        $period = CarbonPeriod::create($batch->start_date, $batch->end_date);

        // Hitung beban kerja awal staf pada rentang tanggal batch di luar batch ini.
        $startDate = $batch->start_date->toDateString();
        $endDateExclusive = $batch->end_date->copy()->addDay()->toDateString();
        $workload = [];
        foreach ($activeStaff as $st) {
            $workload[$st->id] = ScheduleAssignment::where('staff_id', $st->id)
                ->where('schedule_date', '>=', $startDate)
                ->where('schedule_date', '<', $endDateExclusive)
                ->where('batch_id', '!=', $batch->id)
                ->whereIn('status', ['draft', 'published'])
                ->count();
        }

        $created = 0;
        $totalRequired = 0;
        $shortages = [];

        DB::transaction(function () use (
            $batch,
            $requirements,
            $activeStaff,
            $period,
            &$workload,
            &$created,
            &$totalRequired,
            &$shortages
        ) {
            // Bersihkan penugasan draft lama pada batch ini sebelum generate ulang.
            ScheduleAssignment::where('batch_id', $batch->id)->delete();

            foreach ($period as $day) {
                $dateStr = $day->toDateString();

                $availableStaffIds = Availability::whereDate('date', $dateStr)
                    ->where('status', 'available')
                    ->pluck('staff_id')
                    ->map(fn ($id) => (int) $id)
                    ->all();

                foreach ($requirements as $req) {
                    $needed = (int) $req->required_count;
                    $totalRequired += $needed;
                    $assignedForSlot = 0;

                    // Urutkan kandidat: beban kerja terendah, lalu preferensi lokasi jika tersedia.
                    $candidates = $activeStaff
                        ->filter(fn ($st) => in_array((int) $st->id, $availableStaffIds, true))
                        ->sortBy(function ($st) use ($workload, $req) {
                            $load = $workload[$st->id] ?? 0;
                            $locationPenalty = (($st->preferred_location_id ?? null) === $req->location_id) ? 0 : 1;

                            return ($load * 10) + $locationPenalty;
                        });

                    foreach ($candidates as $candidate) {
                        if ($assignedForSlot >= $needed) {
                            break;
                        }

                        if ($this->hasOverlap($candidate->id, $dateStr, $req->shift)) {
                            continue;
                        }

                        ScheduleAssignment::create([
                            'batch_id' => $batch->id,
                            'schedule_date' => $dateStr,
                            'location_id' => $req->location_id,
                            'shift_id' => $req->shift_id,
                            'staff_id' => $candidate->id,
                            'status' => $batch->status === 'published' ? 'published' : 'draft',
                        ]);

                        $workload[$candidate->id] = ($workload[$candidate->id] ?? 0) + 1;
                        $assignedForSlot++;
                        $created++;
                    }

                    if ($assignedForSlot < $needed) {
                        $kurang = $needed - $assignedForSlot;
                        $shortages[] = "{$dateStr} · {$req->location->name} ({$req->shift->name}): kurang {$kurang} dari {$needed} personel.";
                    }
                }
            }

            $batch->update([
                'required_count' => $totalRequired,
                'created_count' => $created,
                'shortage_count' => max(0, $totalRequired - $created),
            ]);
        });

        return [
            'created' => $created,
            'required' => $totalRequired,
            'shortages' => $shortages,
        ];
    }
}
