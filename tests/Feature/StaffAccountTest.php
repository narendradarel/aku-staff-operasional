<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoStaffSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StaffAccountTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        if (
            config('database.default') !== 'sqlite'
            || config('database.connections.sqlite.database') !== ':memory:'
            || config('database.connections.sqlite.url')
        ) {
            throw new \RuntimeException('Pengujian dibatalkan. Gunakan SQLite in-memory.');
        }
    }

    public function test_public_registration_is_removed_and_only_admin_can_create_staff(): void
    {
        $this->get(route('login'))->assertDontSee('Daftar akun staf');
        $this->get('/register')->assertNotFound();
        $this->post('/register')->assertNotFound();
        $this->get(route('staff.create'))->assertRedirectToRoute('login');
        $this->post(route('staff.store'))->assertRedirectToRoute('login');

        $staffUser = User::factory()->create(['role' => 'staff']);
        $this->actingAs($staffUser)->get(route('staff.create'))->assertForbidden();
        $this->post(route('staff.store'))->assertForbidden();
        $this->assertDatabaseCount('staff', 0);
    }

    public function test_admin_can_create_a_staff_profile_and_login_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('staff.create'))
            ->assertOk()
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false);

        $this->post(route('staff.store'), [
            'code' => 'STF-BARU-001',
            'name' => 'Staf Baru',
            'skill' => 'Cleaning Service',
            'email' => 'baru@example.test',
            'password' => 'PasswordBaru123!',
            'password_confirmation' => 'PasswordBaru123!',
            'role' => 'admin',
        ])->assertRedirectToRoute('staff.index')->assertSessionHasNoErrors();

        $user = User::where('email', 'baru@example.test')->sole();
        $this->assertSame('staff', $user->role);
        $this->assertSame('Staf Baru', $user->staff->name);
        $this->assertSame('STF-BARU-001', $user->staff->code);
        $this->assertSame('Cleaning Service', $user->staff->skill);
        $this->assertTrue($user->staff->is_active);
        $this->assertTrue(Hash::check('PasswordBaru123!', $user->password));
        $this->assertAuthenticatedAs($admin);

        $this->post(route('logout'))->assertRedirectToRoute('login');
        $this->post(route('login.submit'), [
            'email' => $user->email,
            'password' => 'PasswordBaru123!',
        ])->assertRedirectToRoute('staff-portal.index');
        $this->get(route('staff-portal.index'))->assertOk()->assertSee($user->staff->code);
        $this->get(route('dashboard'))->assertForbidden();
    }

    public function test_duplicate_email_and_invalid_password_do_not_create_a_staff_profile(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'email' => 'terdaftar@example.test']);

        $this->actingAs($admin)
            ->from(route('staff.create'))
            ->post(route('staff.store'), [
                'code' => 'STF-BARU-001',
                'name' => 'Staf Duplikat',
                'email' => 'terdaftar@example.test',
                'password' => 'PasswordBaru123!',
                'password_confirmation' => 'PasswordLain123!',
            ])
            ->assertRedirectToRoute('staff.create')
            ->assertSessionHasErrors(['email', 'password'])
            ->assertSessionMissing('_old_input.password')
            ->assertSessionMissing('_old_input.password_confirmation');

        $this->assertAuthenticatedAs($admin);
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('staff', 0);
    }

    public function test_staff_login_from_an_admin_url_goes_to_the_staff_portal(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $this->get(route('availability.index'))->assertRedirectToRoute('login');

        $this->post(route('login.submit'), ['email' => $staff->email, 'password' => 'password'])
            ->assertRedirectToRoute('staff-portal.index')
            ->assertSessionMissing('url.intended');

        $this->get(route('availability.index'))
            ->assertForbidden()
            ->assertSee('Ke Jadwal Saya')
            ->assertSee('Ganti Akun');
        $this->post(route('logout'))->assertRedirectToRoute('login');
        $this->assertGuest();
    }

    public function test_admin_login_returns_to_the_requested_availability_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $availabilityUrl = route('availability.index', ['date' => today()->toDateString()]);
        $this->get($availabilityUrl)->assertRedirectToRoute('login');

        $this->post(route('login.submit'), ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect($availabilityUrl);
    }

    public function test_demo_seeder_creates_forty_staff_accounts_and_can_be_rerun(): void
    {
        $this->seed(DemoStaffSeeder::class);
        $this->seed(DemoStaffSeeder::class);

        $this->assertDatabaseCount('users', 40);
        $this->assertDatabaseCount('staff', 40);
        $this->assertDatabaseCount('availabilities', 120);

        $this->post(route('login.submit'), [
            'email' => 'staf.demo40@example.test',
            'password' => 'DemoStaff123!',
        ])->assertRedirectToRoute('staff-portal.index');
        $this->get(route('staff-portal.index'))->assertOk()->assertSee('DEMO-STF-040');
    }
}
