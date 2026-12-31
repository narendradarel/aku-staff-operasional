<?php

namespace Tests\Feature;

use App\Models\Availability;
use App\Models\ScheduleBatch;
use App\Models\Shift;
use App\Models\ShiftRequirement;
use App\Models\Staff;
use App\Models\User;
use App\Models\WorkLocation;
use App\Services\ShiftDurationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SchedulingWorkflowTest extends TestCase
{
    use RefreshDatabase {
        refreshDatabase as private runSafeRefreshDatabase;
    }

    // ==================================================
    // PENGAMAN DATABASE TESTING
    // ==================================================

    public function refreshDatabase()
    {
        if (
            config('database.default') !== 'sqlite' ||
            config('database.connections.sqlite.database') !== ':memory:' ||
            !empty(config('database.connections.sqlite.url'))
        ) {
            throw new \RuntimeException(
                'Pengujian dibatalkan. Gunakan SQLite in-memory.'
            );
        }

        $this->runSafeRefreshDatabase();
    }

    // ==================================================
    // HELPER PEMBUATAN DATA PENGUJIAN
    // ==================================================

    private function createAdmin(): User
    {
        return User::create([
            'name' => 'Admin Pengujian',
            'email' => 'admin@test.local',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);
    }

    private function createStaff(
        string $code,
        string $name
    ): Staff
    {
        return Staff::create([
            'code' => $code,
            'name' => $name,
            'skill' => 'Cleaning Service',
            'is_active' => true,
        ]);
    }

    private function createStaffUser(Staff $staff): User
    {
        return User::create([
            'name' => $staff->name,
            'email' => strtolower($staff->code) . '@test.local',
            'password' => Hash::make('password123'),
            'role' => 'staff',
            'staff_id' => $staff->id,
        ]);
    }

    // ==================================================
    // TEST 1: END-TO-END SCHEDULING WORKFLOW
    // ==================================================

    public function test_end_to_end_scheduling_workflow(): void
    {
        $admin = $this->createAdmin();

        $staff = $this->createStaff(
            'STF-UJI-001',
            'Andi Pengujian'
        );

        $otherStaff = $this->createStaff(
            'STF-UJI-002',
            'Budi Pengujian'
        );

        $unavailableStaff = $this->createStaff(
            'STF-UJI-003',
            'Candra Pengujian'
        );

        $staffUser = $this->createStaffUser($staff);

        $location = WorkLocation::create([
            'name' => 'Gedung Pengujian A',
            'address' => 'Alamat Pengujian A',
            'is_active' => true,
        ]);

        $otherLocation = WorkLocation::create([
            'name' => 'Gedung Pengujian B',
            'is_active' => true,
        ]);

        $shift = Shift::create([
            'name' => 'Shift Pagi Uji',
            'start_time' => '07:00:00',
            'end_time' => '15:00:00',
            'is_active' => true,
        ]);

        $date = today()->toDateString();

        // 1. Pengujian hak akses staf

        $this->post(route('login.submit'), [
            'email' => $staffUser->email,
            'password' => 'password123',
        ])->assertRedirectToRoute('staff-portal.index');
        $this->assertAuthenticatedAs($staffUser);
        $this->get('/')->assertRedirectToRoute('staff-portal.index');

        $this->get(route('locations.index'))->assertForbidden();
        $this->get(route('reports.index'))->assertForbidden();
        $this->get(route('reports.print'))->assertForbidden();

        $this->post(route('logout'))->assertRedirectToRoute('login');
        $this->assertGuest();

        $this->post(route('login.submit'), [
            'email' => $admin->email,
            'password' => 'password123',
        ])->assertRedirectToRoute('dashboard');
        $this->assertAuthenticatedAs($admin);
        $this->get('/')->assertRedirectToRoute('dashboard');
        $this->get(route('staff-portal.index'))->assertForbidden();

        // 2. Admin mengatur kebutuhan personel

        $this->actingAs($admin)
            ->put(route('requirements.update'), [
                'needs' => [
                    "{$location->id}-{$shift->id}" => 2,
                ],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('shift_requirements', [
            'location_id' => $location->id,
            'shift_id' => $shift->id,
            'required_count' => 2,
        ]);

        // 3. Admin menginput ketersediaan staf

        $this->actingAs($admin)
            ->put(route('availability.update'), [
                'date' => $date,
                'records' => [
                    $staff->id => [
                        'status' => 'available',
                        'notes' => 'Siap bertugas',
                    ],
                    $otherStaff->id => [
                        'status' => 'available',
                        'notes' => 'Siap bertugas',
                    ],
                    $unavailableStaff->id => [
                        'status' => 'unavailable',
                        'notes' => 'Tidak dapat bertugas',
                    ],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('availabilities', [
            'staff_id' => $staff->id,
            'status' => 'available',
        ]);

        // 4. Generate jadwal otomatis

        $this->actingAs($admin)
            ->post(route('schedules.batches.store'), [
                'title' => 'Batch Pengujian Harian',
                'start_date' => $date,
                'end_date' => $date,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $batch = ScheduleBatch::where(
            'title',
            'Batch Pengujian Harian'
        )->firstOrFail();

        $this->assertEquals(
            'draft',
            $batch->status
        );

        $this->assertEquals(
            2,
            $batch->assignments()->count()
        );

        // Staf yang tidak tersedia tidak boleh dijadwalkan

        $this->assertDatabaseMissing('schedule_assignments', [
            'batch_id' => $batch->id,
            'staff_id' => $unavailableStaff->id,
        ]);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('assignmentCount', 2)
            ->assertViewHas('draftCount', 2)
            ->assertSee($staff->name)
            ->assertSee($otherStaff->name);

        $filters = [
            'start_date' => $date,
            'end_date' => $date,
        ];

        // 5. Jadwal draft tidak boleh tampil di portal staf

        $this->actingAs($staffUser)
            ->get(route('staff-portal.index', $filters))
            ->assertOk()
            ->assertViewHas(
                'assignments',
                fn ($rows) => $rows->isEmpty()
            );

        // Laporan published belum memiliki data

        $this->actingAs($admin)
            ->get(route('reports.index', $filters))
            ->assertOk()
            ->assertViewHas('totalShifts', 0);

        // 6. Admin mempublikasikan jadwal

        $this->actingAs($admin)
            ->post(route('schedules.batches.publish', [
                'batch' => $batch->id,
            ]))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertEquals(
            'published',
            $batch->fresh()->status
        );

        $this->assertEquals(
            2,
            $batch->assignments()
                ->where('status', 'published')
                ->count()
        );

        $this->get(route('availability.index', ['date' => $date]))
            ->assertOk()
            ->assertViewHas('booked', fn ($bookings) => $bookings->has($staff->id))
            ->assertSee('Sudah Terjadwal')
            ->assertSee($location->name)
            ->assertSee($shift->name);

        // 7. Portal hanya menampilkan jadwal staf login

        $this->actingAs($staffUser)
            ->get(route('staff-portal.index', $filters))
            ->assertOk()
            ->assertSee('Gedung Pengujian A')
            ->assertSee('Shift Pagi Uji')
            ->assertViewHas(
                'assignments',
                fn ($rows) =>
                    $rows->count() === 1 &&
                    (int) $rows->first()->staff_id === (int) $staff->id
            )
            ->assertViewHas(
                'totalHours',
                fn ($hours) => (float) $hours === 8.0
            );

        // 8. Pengujian total laporan

        $this->actingAs($admin)
            ->get(route('reports.index', $filters))
            ->assertOk()
            ->assertSee('Andi Pengujian')
            ->assertSee('Budi Pengujian')
            ->assertViewHas('totalShifts', 2)
            ->assertViewHas(
                'totalHours',
                fn ($hours) => (float) $hours === 16.0
            )
            ->assertViewHas(
                'locationSummary',
                fn ($rows) => $rows->count() === 1
                    && $rows->first()['location']->is($location)
                    && $rows->first()['unique_staff'] === 2
            );

        $this->get(route('reports.index', [
            ...$filters,
            'location_id' => $otherLocation->id,
        ]))
            ->assertOk()
            ->assertViewHas('selectedLocation', fn ($selected) => $selected->is($otherLocation))
            ->assertViewHas('totalShifts', 0);

        // 9. Pengujian pencarian nama staf dan filter lokasi

        $searchFilters = array_merge($filters, [
            'q' => 'Andi Pengujian',
            'location_id' => $location->id,
        ]);

        $this->actingAs($admin)
            ->get(route('reports.index', $searchFilters))
            ->assertOk()
            ->assertSee('Andi Pengujian')
            ->assertDontSee('Budi Pengujian')
            ->assertViewHas('totalShifts', 1);

        // 10. Pengujian hasil cetak laporan

        $this->actingAs($admin)
            ->get(route('reports.print', $searchFilters))
            ->assertOk()
            ->assertViewIs('reports.print')
            ->assertSee('Andi Pengujian')
            ->assertDontSee('Budi Pengujian')
            ->assertViewHas(
                'totalHours',
                fn ($hours) => (float) $hours === 8.0
            );
    }

    // ==================================================
    // TEST 2: OVERNIGHT CONFLICT AND STAFF SHORTAGE
    // ==================================================

    public function test_overnight_conflict_and_staff_shortage(): void
    {
        $admin = $this->createAdmin();

        $staff = $this->createStaff(
            'STF-NIGHT-001',
            'Personel Shift Malam'
        );

        $locationA = WorkLocation::create([
            'name' => 'Lokasi Uji A',
            'is_active' => true,
        ]);

        $locationB = WorkLocation::create([
            'name' => 'Lokasi Uji B',
            'is_active' => true,
        ]);

        $nightShift = Shift::create([
            'name' => 'Shift Malam',
            'start_time' => '23:00:00',
            'end_time' => '07:00:00',
            'is_active' => true,
        ]);

        $earlyShift = Shift::create([
            'name' => 'Shift Dini Hari',
            'start_time' => '05:00:00',
            'end_time' => '09:00:00',
            'is_active' => true,
        ]);

        $eveningShift = Shift::create([
            'name' => 'Shift Sore',
            'start_time' => '15:00:00',
            'end_time' => '23:00:00',
            'is_active' => true,
        ]);

        $firstDate = today()->toDateString();

        $nextDate = today()
            ->addDay()
            ->toDateString();

        // Staf tersedia pada kedua tanggal

        foreach ([$firstDate, $nextDate] as $date) {
            Availability::create([
                'staff_id' => $staff->id,
                'date' => $date,
                'status' => 'available',
                'notes' => 'Data pengujian',
                'updated_by' => $admin->id,
            ]);
        }

        // Kebutuhan shift malam pada tanggal pertama

        $nightRequirement = ShiftRequirement::create([
            'location_id' => $locationA->id,
            'shift_id' => $nightShift->id,
            'required_count' => 1,
        ]);

        // Generate batch shift malam

        $this->actingAs($admin)
            ->post(route('schedules.batches.store'), [
                'title' => 'Batch Shift Malam',
                'start_date' => $firstDate,
                'end_date' => $firstDate,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $firstBatch = ScheduleBatch::where(
            'title',
            'Batch Shift Malam'
        )->firstOrFail();

        $this->assertEquals(
            1,
            $firstBatch->assignments()->count()
        );

        // Publikasikan jadwal pertama

        $this->actingAs($admin)
            ->post(route('schedules.batches.publish', [
                'batch' => $firstBatch->id,
            ]))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        // Ubah kebutuhan pada tanggal berikutnya

        $nightRequirement->update([
            'required_count' => 0,
        ]);

        // Shift 05.00 - 09.00 bertabrakan
        // dengan shift malam sebelumnya

        ShiftRequirement::create([
            'location_id' => $locationB->id,
            'shift_id' => $earlyShift->id,
            'required_count' => 1,
        ]);

        // Shift 15.00 - 23.00 tidak bertabrakan

        ShiftRequirement::create([
            'location_id' => $locationB->id,
            'shift_id' => $eveningShift->id,
            'required_count' => 1,
        ]);

        // Generate batch kedua

        $this->actingAs($admin)
            ->post(route('schedules.batches.store'), [
                'title' => 'Batch Pengujian Bentrok',
                'start_date' => $nextDate,
                'end_date' => $nextDate,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors()
            ->assertSessionHas('shortages');

        $secondBatch = ScheduleBatch::where(
            'title',
            'Batch Pengujian Bentrok'
        )->firstOrFail();

        // Dari dua kebutuhan, hanya satu yang valid

        $this->assertEquals(
            1,
            $secondBatch->assignments()->count()
        );

        // Shift yang bentrok tidak boleh dibuat

        $this->assertDatabaseMissing('schedule_assignments', [
            'batch_id' => $secondBatch->id,
            'staff_id' => $staff->id,
            'shift_id' => $earlyShift->id,
        ]);

        // Shift yang valid harus tetap disimpan

        $this->assertDatabaseHas('schedule_assignments', [
            'batch_id' => $secondBatch->id,
            'staff_id' => $staff->id,
            'shift_id' => $eveningShift->id,
        ]);

        // Jadwal sebelumnya tidak boleh terhapus

        $this->assertDatabaseHas('schedule_assignments', [
            'batch_id' => $firstBatch->id,
            'staff_id' => $staff->id,
            'shift_id' => $nightShift->id,
            'status' => 'published',
        ]);

        $this->get(route('availability.index', ['date' => $nextDate]))
            ->assertOk()
            ->assertSee('<select name="records[' . $staff->id . '][status]">', false)
            ->assertViewHas('booked', function ($bookings) use ($staff, $nightShift, $eveningShift) {
                $shiftIds = $bookings->get($staff->id, collect())->pluck('shift_id')->all();

                return in_array($nightShift->id, $shiftIds, true)
                    && in_array($eveningShift->id, $shiftIds, true);
            });

        $this->get(route('availability.index', ['date' => $nextDate, 'status' => 'available']))
            ->assertOk()
            ->assertSee($staff->code);

        $this->get(route('schedules.index', ['batch_id' => $firstBatch->id, 'date' => $firstDate]))
            ->assertOk()
            ->assertSee($staff->code)
            ->assertSee('Ganti Staf')
            ->assertViewHas('scheduleSlots', function ($slots) use ($nightShift) {
                $savedSlot = collect($slots)->firstWhere('shift_id', $nightShift->id);

                return $savedSlot && $savedSlot['assigned'] === 1 && $savedSlot['shortage'] === 0;
            });

        $replacement = $this->createStaff('STF-NIGHT-002', 'Pengganti Shift Malam');
        $secondBatch->assignments()->create([
            'schedule_date' => $nextDate,
            'location_id' => $locationB->id,
            'shift_id' => $earlyShift->id,
            'staff_id' => $replacement->id,
            'status' => 'draft',
        ]);

        $nightAssignment = $firstBatch->assignments()->sole();
        Availability::create([
            'staff_id' => $replacement->id,
            'date' => $nightAssignment->schedule_date->toDateString(),
            'status' => 'available',
        ]);
        $this->put(route('schedules.assignments.update', $nightAssignment), [
            'staff_id' => $replacement->id,
        ])->assertSessionHasErrors([
            'staff_id' => "Staf {$replacement->name} sudah memiliki jadwal lain yang bentrok pada tanggal tersebut.",
        ]);

        $this->assertSame($staff->id, $nightAssignment->fresh()->staff_id);
    }

    public function test_staff_can_work_in_a_new_batch_the_day_after_a_shift_ends_at_2359(): void
    {
        $admin = $this->createAdmin();
        $automatic = $this->createStaff('STF-DEC-001', 'Staf Otomatis');
        $manual = $this->createStaff('STF-DEC-002', 'Staf Manual');
        $firstDate = '2026-12-30';
        $nextDate = '2026-12-31';
        $location = WorkLocation::create(['name' => 'Lokasi Desember']);
        $shift = Shift::create(['name' => 'Shift Sore', 'start_time' => '15:00:00', 'end_time' => '23:59:00']);
        ShiftRequirement::create(['location_id' => $location->id, 'shift_id' => $shift->id, 'required_count' => 2]);

        foreach ([$automatic, $manual] as $staff) {
            Availability::create(['staff_id' => $staff->id, 'date' => $firstDate, 'status' => 'available']);
        }
        Availability::create(['staff_id' => $automatic->id, 'date' => $nextDate, 'status' => 'available']);

        $this->actingAs($admin)->post(route('schedules.batches.store'), [
            'title' => '30 Desember', 'start_date' => $firstDate, 'end_date' => $firstDate,
        ])->assertSessionHasNoErrors();
        $previous = ScheduleBatch::where('title', '30 Desember')->sole();
        $this->assertSame('draft', $previous->status);
        $this->assertSame(2, $previous->assignments()->count());

        $this->post(route('schedules.batches.store'), [
            'title' => '31 Desember', 'start_date' => $nextDate, 'end_date' => $nextDate,
        ])->assertSessionHasNoErrors();
        $next = ScheduleBatch::where('title', '31 Desember')->sole();
        $this->assertSame($automatic->id, $next->assignments()->sole()->staff_id);

        $this->post(route('schedules.batches.publish', $previous))->assertSessionHasNoErrors();
        $this->get(route('availability.index', ['date' => $nextDate]))
            ->assertViewHas('booked', fn ($booked) => !$booked->has($manual->id));

        $this->put(route('availability.update'), [
            'date' => $nextDate, 'records' => [$manual->id => ['status' => 'available']],
        ])->assertSessionHasNoErrors();

        $this->get(route('schedules.index', ['batch_id' => $next->id]))
            ->assertViewHas('candidateSlots', function ($slots) use ($nextDate, $location, $shift, $manual) {
                $candidate = collect($slots["{$nextDate}-{$location->id}-{$shift->id}"])->firstWhere('id', $manual->id);

                return $candidate['status'] === 'available' && !$candidate['conflict'];
            });

        $this->post(route('schedules.batches.assign', $next), [
            'schedule_date' => $nextDate,
            'location_id' => $location->id,
            'shift_id' => $shift->id,
            'staff_id' => $manual->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame([$automatic->id, $manual->id], $next->assignments()->orderBy('staff_id')->pluck('staff_id')->all());
    }

    public function test_admin_can_change_draft_shift_hours_without_creating_a_conflict(): void
    {
        $admin = $this->createAdmin();
        $staff = $this->createStaff('STF-EDIT-001', 'Staf Uji Jam');
        $date = '2026-12-30';
        $location = WorkLocation::create(['name' => 'Lokasi Uji Jam']);
        $morning = Shift::create(['name' => 'Pagi', 'start_time' => '07:00:00', 'end_time' => '12:00:00']);
        $afternoon = Shift::create(['name' => 'Siang', 'start_time' => '15:00:00', 'end_time' => '23:59:00']);
        $batch = ScheduleBatch::create(['title' => 'Draf Uji Jam', 'start_date' => $date, 'end_date' => $date]);

        foreach ([$morning, $afternoon] as $shift) {
            $batch->assignments()->create([
                'staff_id' => $staff->id,
                'location_id' => $location->id,
                'shift_id' => $shift->id,
                'schedule_date' => $date,
                'status' => 'draft',
            ]);
        }

        $url = route('shifts.update', $morning);
        $form = ['name' => $morning->name, 'start_time' => '07:00', 'is_active' => 1];

        $this->actingAs($admin)->put($url, [...$form, 'end_time' => '16:00'])
            ->assertSessionHasErrors('start_time');
        $this->assertSame('12:00', substr($morning->fresh()->end_time, 0, 5));

        $this->put($url, [...$form, 'end_time' => '15:00'])
            ->assertRedirectToRoute('shifts.index')
            ->assertSessionHasNoErrors();
        $this->assertSame('15:00', substr($morning->fresh()->end_time, 0, 5));
        $this->assertSame(2, $batch->assignments()->count());

        $this->post(route('schedules.batches.publish', $batch))->assertSessionHasNoErrors();
        $this->get(route('shifts.edit', $morning))
            ->assertOk()
            ->assertViewHas('hasPublishedAssignments', true)
            ->assertSee('Tambah shift baru');
        $this->put($url, [...$form, 'end_time' => '14:00'])
            ->assertSessionHasErrors('start_time');
        $this->assertSame('15:00', substr($morning->fresh()->end_time, 0, 5));
        $this->put($url, [...$form, 'end_time' => '15:00', 'is_active' => 0])
            ->assertSessionHasNoErrors();
        $this->assertFalse($morning->fresh()->is_active);
    }

    public function test_workload_includes_other_assignments_on_batch_end_date(): void
    {
        $admin = $this->createAdmin();
        $first = $this->createStaff('STF-LOAD-001', 'Andi');
        $second = $this->createStaff('STF-LOAD-002', 'Budi');
        $location = WorkLocation::create(['name' => 'Lokasi Pemerataan']);
        $morning = Shift::create([
            'name' => 'Pagi',
            'start_time' => '07:00:00',
            'end_time' => '15:00:00',
        ]);
        $evening = Shift::create([
            'name' => 'Sore',
            'start_time' => '15:00:00',
            'end_time' => '23:00:00',
        ]);
        $date = today()->toDateString();

        foreach ([$first, $second] as $staff) {
            Availability::create([
                'staff_id' => $staff->id,
                'date' => $date,
                'status' => 'available',
                'updated_by' => $admin->id,
            ]);
        }

        $existingBatch = ScheduleBatch::create([
            'title' => 'Batch pagi',
            'start_date' => $date,
            'end_date' => $date,
        ]);
        $existingBatch->assignments()->create([
            'schedule_date' => $date,
            'location_id' => $location->id,
            'shift_id' => $morning->id,
            'staff_id' => $first->id,
            'status' => 'draft',
        ]);
        ShiftRequirement::create([
            'location_id' => $location->id,
            'shift_id' => $evening->id,
            'required_count' => 1,
        ]);

        $this->actingAs($admin)
            ->post(route('schedules.batches.store'), [
                'title' => 'Batch sore',
                'start_date' => $date,
                'end_date' => $date,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $assignment = ScheduleBatch::where('title', 'Batch sore')->sole()->assignments()->sole();
        $this->assertSame($second->id, $assignment->staff_id);
    }

    public function test_only_available_staff_can_be_generated_assigned_or_used_as_replacements(): void
    {
        $admin = $this->createAdmin();
        $available = $this->createStaff('STF-MANUAL-001', 'Staf Tersedia');
        $onLeave = $this->createStaff('STF-MANUAL-002', 'Staf Izin');
        $conflicting = $this->createStaff('STF-MANUAL-003', 'Staf Bentrok');
        $unavailable = $this->createStaff('STF-MANUAL-004', 'Staf Berhalangan');
        $unreported = $this->createStaff('STF-MANUAL-005', 'Staf Belum Melapor');
        $date = today()->toDateString();

        $location = WorkLocation::create(['name' => 'Gedung Manual A']);
        $shift = Shift::create([
            'name' => 'Shift Manual Pagi',
            'start_time' => '07:00:00',
            'end_time' => '15:00:00',
        ]);

        Availability::create(['staff_id' => $available->id, 'date' => $date, 'status' => 'available', 'updated_by' => $admin->id]);
        $leaveRecord = Availability::create([
            'staff_id' => $onLeave->id,
            'date' => $date,
            'status' => 'leave',
            'notes' => 'Izin keluarga',
            'updated_by' => $admin->id,
        ]);
        Availability::create(['staff_id' => $conflicting->id, 'date' => $date, 'status' => 'available', 'updated_by' => $admin->id]);
        Availability::create(['staff_id' => $unavailable->id, 'date' => $date, 'status' => 'unavailable']);
        Availability::create([
            'staff_id' => $unreported->id,
            'date' => today()->addDay()->toDateString(),
            'status' => 'available',
        ]);

        $existingBatch = ScheduleBatch::create([
            'title' => 'Batch Jadwal Bentrok',
            'start_date' => $date,
            'end_date' => $date,
            'status' => 'draft',
        ]);
        $existingBatch->assignments()->create([
            'schedule_date' => $date,
            'location_id' => $location->id,
            'shift_id' => $shift->id,
            'staff_id' => $conflicting->id,
            'status' => 'draft',
        ]);

        ShiftRequirement::create([
            'location_id' => $location->id,
            'shift_id' => $shift->id,
            'required_count' => 3,
        ]);

        $this->actingAs($admin)
            ->post(route('schedules.batches.store'), [
                'title' => 'Batch Manual',
                'start_date' => $date,
                'end_date' => $date,
            ])
            ->assertRedirect();

        $batch = ScheduleBatch::where('title', 'Batch Manual')->sole();
        $assignment = $batch->assignments()->sole();
        $this->assertSame($available->id, $assignment->staff_id);

        $this->actingAs($admin)
            ->get(route('schedules.index', ['batch_id' => $batch->id]))
            ->assertViewHas('shortageSlots', fn ($slots) => count($slots) === 1 && $slots[0]['shortage'] === 2)
            ->assertViewHas('replacementStaffByDate', fn ($staffByDate) =>
                $staffByDate[$date]->pluck('id')->sort()->values()->all() === [$available->id, $conflicting->id]
            )
            ->assertViewHas('candidateSlots', function ($slots) use ($date, $location, $shift, $onLeave, $conflicting) {
                $candidates = $slots["{$date}-{$location->id}-{$shift->id}"];
                $leave = collect($candidates)->firstWhere('id', $onLeave->id);
                $blocked = collect($candidates)->firstWhere('id', $conflicting->id);

                return $leave['status'] === 'leave'
                    && $leave['note'] === 'Izin keluarga'
                    && $leave['conflict'] === false
                    && $blocked['conflict'] === true;
            });

        $slot = ['schedule_date' => $date, 'location_id' => $location->id, 'shift_id' => $shift->id];
        $assignRoute = route('schedules.batches.assign', $batch);
        $replaceRoute = route('schedules.assignments.update', $assignment);

        foreach ([$onLeave, $unavailable, $unreported] as $staff) {
            $this->post($assignRoute, [...$slot, 'staff_id' => $staff->id])
                ->assertSessionHasErrors('staff_id');
            $this->put($replaceRoute, ['staff_id' => $staff->id])
                ->assertSessionHasErrors('staff_id');
        }
        $this->assertSame(1, $batch->assignments()->count());
        $this->assertSame($available->id, $assignment->refresh()->staff_id);

        $leaveRecord->update(['status' => 'available']);
        $this->post($assignRoute, [...$slot, 'staff_id' => $onLeave->id, 'notes' => 'Kembali tersedia'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('schedule_assignments', [
            'batch_id' => $batch->id,
            'staff_id' => $onLeave->id,
            'notes' => 'Kembali tersedia',
        ]);

        $this->actingAs($admin)
            ->get(route('availability.index', ['date' => $date]))
            ->assertOk()
            ->assertSee('Sudah Terjadwal')
            ->assertSee($onLeave->name)
            ->assertSee($location->name)
            ->assertSee($shift->name);

        $this->post($assignRoute, [...$slot, 'staff_id' => $conflicting->id])
            ->assertSessionHasErrors([
                'staff_id' => "Staf {$conflicting->name} sudah memiliki jadwal lain yang bentrok pada tanggal tersebut.",
            ]);

        Availability::create(['staff_id' => $unreported->id, 'date' => $date, 'status' => 'available']);
        $this->put($replaceRoute, ['staff_id' => $unreported->id])->assertSessionHasNoErrors();
        $this->assertSame($unreported->id, $assignment->refresh()->staff_id);
    }

    public function test_admin_can_fill_a_slot_with_multiple_staff_in_one_request(): void
    {
        $admin = $this->createAdmin();
        $first = $this->createStaff('STF-BULK-001', 'Staf Pertama');
        $second = $this->createStaff('STF-BULK-002', 'Staf Kedua');
        $third = $this->createStaff('STF-BULK-003', 'Staf Ketiga');
        $conflicting = $this->createStaff('STF-BULK-004', 'Staf Bentrok');
        $date = today()->toDateString();
        foreach ([$first, $second, $third, $conflicting] as $staff) {
            Availability::create(['staff_id' => $staff->id, 'date' => $date, 'status' => 'available']);
        }
        $location = WorkLocation::create(['name' => 'Gedung Penempatan Bersamaan']);
        $shift = Shift::create([
            'name' => 'Shift Penempatan Bersamaan',
            'start_time' => '07:00:00',
            'end_time' => '15:00:00',
        ]);
        ShiftRequirement::create([
            'location_id' => $location->id,
            'shift_id' => $shift->id,
            'required_count' => 3,
        ]);
        $batch = ScheduleBatch::create([
            'title' => 'Batch Penempatan Bersamaan',
            'start_date' => $date,
            'end_date' => $date,
            'status' => 'published',
            'required_count' => 3,
            'shortage_count' => 3,
        ]);
        $otherBatch = ScheduleBatch::create([
            'title' => 'Batch Lain',
            'start_date' => $date,
            'end_date' => $date,
            'status' => 'draft',
        ]);
        $slot = [
            'schedule_date' => $date,
            'location_id' => $location->id,
            'shift_id' => $shift->id,
        ];
        $otherBatch->assignments()->create([...$slot, 'staff_id' => $conflicting->id, 'status' => 'draft']);
        $route = route('schedules.batches.assign', $batch);

        $this->actingAs($admin)->post($route, [...$slot, 'staff_ids' => [$first->id, $first->id]])
            ->assertSessionHasErrors('staff_ids.0');
        $this->post($route, [...$slot, 'staff_ids' => [$first->id, $second->id, $third->id, $conflicting->id]])
            ->assertSessionHasErrors('staff_ids');
        $this->post($route, [...$slot, 'staff_ids' => [$first->id, $conflicting->id]])
            ->assertSessionHasErrors('staff_id');

        $thirdAvailability = Availability::availableOn($date)->where('staff_id', $third->id)->sole();
        $thirdAvailability->update(['status' => 'leave']);
        $this->post($route, [...$slot, 'staff_ids' => [$first->id, $second->id, $third->id]])
            ->assertSessionHasErrors('staff_id');
        $this->assertSame(0, $batch->assignments()->count());
        $this->assertSame(3, $batch->refresh()->shortage_count);

        $thirdAvailability->update(['status' => 'available']);
        $staffIds = [$first->id, $second->id, $third->id];
        $this->post($route, [...$slot, 'staff_ids' => $staffIds, 'notes' => 'Catatan bersama'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $assignments = $batch->assignments()->whereDate('schedule_date', $date)
            ->where('location_id', $location->id)
            ->where('shift_id', $shift->id)
            ->orderBy('staff_id')
            ->get();
        $this->assertSame($staffIds, $assignments->pluck('staff_id')->all());
        foreach ($assignments as $assignment) {
            $this->assertSame('published', $assignment->status);
            $this->assertSame($admin->id, $assignment->published_by);
            $this->assertSame('Catatan bersama', $assignment->notes);
        }
        $this->assertSame(3, $batch->refresh()->created_count);
        $this->assertSame(0, $batch->shortage_count);

        $this->post($route, [...$slot, 'staff_ids' => [$conflicting->id]])
            ->assertSessionHasErrors('staff_ids');
        $this->assertSame(3, $batch->assignments()->count());
        $this->get(route('schedules.index', ['batch_id' => $batch->id]))->assertViewHas('shortageSlots', []);
    }

    public function test_empty_requirement_slot_is_rendered_after_generation(): void
    {
        $admin = $this->createAdmin();
        $this->createStaff('STF-EMPTY-001', 'Staf Belum Tersedia');
        $date = today()->toDateString();
        $location = WorkLocation::create(['name' => 'Gedung Slot Kosong']);
        $shift = Shift::create([
            'name' => 'Shift Slot Kosong',
            'start_time' => '07:00:00',
            'end_time' => '15:00:00',
        ]);
        ShiftRequirement::create([
            'location_id' => $location->id,
            'shift_id' => $shift->id,
            'required_count' => 3,
        ]);

        $this->actingAs($admin)
            ->post(route('schedules.batches.store'), [
                'title' => 'Batch Slot Kosong',
                'start_date' => $date,
                'end_date' => $date,
            ])
            ->assertRedirect();

        $batch = ScheduleBatch::where('title', 'Batch Slot Kosong')->sole();

        $this->actingAs($admin)
            ->get(route('schedules.index', ['batch_id' => $batch->id]))
            ->assertViewHas('scheduleSlots', fn ($slots) => count($slots) === 1
                && $slots[0]['assigned'] === 0
                && $slots[0]['shortage'] === 3)
            ->assertSee('Periode Aktif · Detail yang Sedang Ditampilkan')
            ->assertSee('Sedang Dibuka')
            ->assertSee('Periode aktif')
            ->assertSee('0/3 terisi')
            ->assertSee('Tugaskan Staf');
    }

    public function test_admin_can_delete_a_schedule_batch_and_its_assignments(): void
    {
        $admin = $this->createAdmin();
        $staff = $this->createStaff('STF-DELETE-001', 'Staf Pengujian Hapus');
        $staffUser = $this->createStaffUser($staff);
        $location = WorkLocation::create(['name' => 'Gedung Pengujian Hapus']);
        $shift = Shift::create([
            'name' => 'Shift Pengujian Hapus',
            'start_time' => '07:00:00',
            'end_time' => '15:00:00',
        ]);
        $date = today()->toDateString();
        $batch = ScheduleBatch::create([
            'title' => 'Batch Salah',
            'start_date' => $date,
            'end_date' => $date,
            'status' => 'published',
        ]);
        $otherBatch = ScheduleBatch::create([
            'title' => 'Batch Lain',
            'start_date' => $date,
            'end_date' => $date,
            'status' => 'draft',
        ]);
        $assignment = $batch->assignments()->create([
            'schedule_date' => $date,
            'location_id' => $location->id,
            'shift_id' => $shift->id,
            'staff_id' => $staff->id,
            'status' => 'published',
        ]);
        $deleteRoute = route('schedules.batches.destroy', $batch);

        $this->actingAs($staffUser)->delete($deleteRoute)->assertForbidden();
        $this->assertModelExists($batch);
        $this->assertModelExists($assignment);

        $this->actingAs($admin)
            ->get(route('schedules.index', ['batch_id' => $batch->id]))
            ->assertSee($deleteRoute)
            ->assertSee(route('schedules.batches.destroy', $otherBatch))
            ->assertSee('aria-label="Hapus periode Batch Salah"', false);

        $this->delete($deleteRoute)
            ->assertRedirectToRoute('schedules.index')
            ->assertSessionHas('success');

        $this->assertModelMissing($batch);
        $this->assertModelMissing($assignment);
        $this->assertModelExists($otherBatch);

        $this->get(route('schedules.index'))
            ->assertViewHas('selectedBatch', fn (ScheduleBatch $selectedBatch) => $selectedBatch->is($otherBatch))
            ->assertDontSee($deleteRoute);
    }

    // ==================================================
    // SHIFT DURATION CALCULATION
    // ==================================================

    public function test_shift_duration_calculation(): void
    {
        $service = app(ShiftDurationService::class);

        $morningShift = new Shift([
            'name' => 'Pagi',
            'start_time' => '07:00:00',
            'end_time' => '15:00:00',
        ]);

        $afternoonShift = new Shift([
            'name' => 'Siang',
            'start_time' => '15:00:00',
            'end_time' => '23:00:00',
        ]);

        $nightShift = new Shift([
            'name' => 'Malam',
            'start_time' => '23:00:00',
            'end_time' => '07:00:00',
        ]);

        $shortShift = new Shift([
            'name' => 'Shift Pendek',
            'start_time' => '08:00:00',
            'end_time' => '12:30:00',
        ]);

        // Shift pagi = 8 jam

        $this->assertEquals(
            8.0,
            $service->calculate($morningShift)
        );

        // Shift siang = 8 jam

        $this->assertEquals(
            8.0,
            $service->calculate($afternoonShift)
        );

        // Shift malam lintas tengah malam = 8 jam

        $this->assertEquals(
            8.0,
            $service->calculate($nightShift)
        );

        // Shift pendek = 4,5 jam

        $this->assertEquals(
            4.5,
            $service->calculate($shortShift)
        );
    }

    // ==================================================
    // TEST 4: REPORT PAGINATION AND PRINT
    // ==================================================

    public function test_report_pagination_and_print(): void
    {
        $admin = $this->createAdmin();

        $date = today()->toDateString();

        $location = WorkLocation::create([
            'name' => 'Lokasi Pagination',
            'is_active' => true,
        ]);

        $shift = Shift::create([
            'name' => 'Shift Pagination',
            'start_time' => '07:00:00',
            'end_time' => '15:00:00',
            'is_active' => true,
        ]);

        // Membuat 12 staf dummy

        for ($i = 1; $i <= 12; $i++) {

            $staff = $this->createStaff(
                sprintf('STF-PG-%03d', $i),
                sprintf('Personel Pagination %02d', $i)
            );

            Availability::create([
                'staff_id' => $staff->id,
                'date' => $date,
                'status' => 'available',
                'notes' => 'Data pagination',
                'updated_by' => $admin->id,
            ]);
        }

        // Membuat kebutuhan sebanyak 12 staf

        ShiftRequirement::create([
            'location_id' => $location->id,
            'shift_id' => $shift->id,
            'required_count' => 12,
        ]);

        // Generate 12 penugasan

        $this->actingAs($admin)
            ->post(route('schedules.batches.store'), [
                'title' => 'Batch Pagination',
                'start_date' => $date,
                'end_date' => $date,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $batch = ScheduleBatch::where(
            'title',
            'Batch Pagination'
        )->firstOrFail();

        $this->assertEquals(
            12,
            $batch->assignments()->count()
        );

        // Publikasikan jadwal

        $this->actingAs($admin)
            ->post(route('schedules.batches.publish', [
                'batch' => $batch->id,
            ]))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $filters = [
            'start_date' => $date,
            'end_date' => $date,
            'q' => 'STF-PG-',
        ];

        // Halaman pertama menampilkan 10 staf

        $this->actingAs($admin)
            ->get(route('reports.index', array_merge(
                $filters,
                ['staff_page' => 1]
            )))
            ->assertOk()
            ->assertViewHas(
                'staffPage',
                fn ($page) =>
                    $page->count() === 10 &&
                    $page->total() === 12
            )
            ->assertViewHas('totalShifts', 12)
            ->assertViewHas(
                'totalHours',
                fn ($hours) => (float) $hours === 96.0
            );

        // Halaman kedua menampilkan 2 staf

        $this->actingAs($admin)
            ->get(route('reports.index', array_merge(
                $filters,
                ['staff_page' => 2]
            )))
            ->assertOk()
            ->assertViewHas(
                'staffPage',
                fn ($page) =>
                    $page->count() === 2 &&
                    $page->currentPage() === 2
            )
            ->assertViewHas('totalShifts', 12)
            ->assertViewHas(
                'totalHours',
                fn ($hours) => (float) $hours === 96.0
            );

        // Dokumen cetak tetap memuat seluruh 12 staf

        $this->actingAs($admin)
            ->get(route('reports.print', $filters))
            ->assertOk()
            ->assertSee(asset('images/Artha.png'))
            ->assertViewHas(
                'staffSummary',
                fn ($rows) => $rows->count() === 12
            )
            ->assertViewHas('totalShifts', 12)
            ->assertViewHas(
                'totalHours',
                fn ($hours) => (float) $hours === 96.0
            );

        $pdf = $this->get(route('reports.pdf', $filters))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertDownload("laporan-penjadwalan-{$date}-sd-{$date}.pdf");

        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        $this->assertStringContainsString('/Subtype /Image', $pdf->getContent());

        $this->get(route('schedules.print', ['date' => $date]))
            ->assertOk()
            ->assertSee(asset('images/Artha.png'));
    }
}
