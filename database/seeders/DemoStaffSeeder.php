<?php

namespace Database\Seeders;

use App\Models\Availability;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoStaffSeeder extends Seeder
{
    public function run(): void
    {
        $dates = [today(), today()->addDay(), today()->addDays(2)];

        DB::transaction(function () use ($dates) {
            for ($number = 1; $number <= 40; $number++) {
                $email = sprintf('staf.demo%02d@example.test', $number);

                if (User::where('email', $email)->exists()) {
                    continue;
                }

                $staff = Staff::create([
                    'code' => sprintf('DEMO-STF-%03d', $number),
                    'name' => sprintf('Staf Demo %02d', $number),
                    'skill' => 'Cleaning Service',
                    'is_active' => true,
                ]);

                User::create([
                    'name' => $staff->name,
                    'email' => $email,
                    'password' => 'DemoStaff123!',
                    'role' => 'staff',
                    'staff_id' => $staff->id,
                ]);

                foreach ($dates as $date) {
                    Availability::create([
                        'staff_id' => $staff->id,
                        'date' => $date->toDateString(),
                        'status' => 'available',
                        'notes' => 'Data dummy untuk pengujian',
                    ]);
                }
            }
        });
    }
}
