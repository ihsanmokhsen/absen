<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use App\Support\AttendanceMeta;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SeederAndRecapTest extends TestCase
{
    use RefreshDatabase;

    public function test_main_admin_can_add_employee_and_it_survives_reseeding(): void
    {
        $this->seed(DatabaseSeeder::class);
        $seededCount = Employee::count();

        $this->post(route('login.store'), ['login' => 'bpad', 'password' => 'bpad1'])
            ->assertRedirect(route('dashboard'));

        $this->get(route('employees.create'))->assertOk();
        $this->post(route('employees.store'), [
            'name' => 'Pegawai Baru Tambahan Admin',
            'bidang' => 'ASET 1',
            'is_active' => '1',
            'position_after' => '__last',
        ])->assertRedirect(route('employees.index'));

        $this->put(route('password.update'), [
            'current_password' => 'bpad1',
            'password' => 'AdminBaru2026',
            'password_confirmation' => 'AdminBaru2026',
        ])->assertSessionHasNoErrors();

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($seededCount + 1, Employee::count());
        $this->assertTrue(Employee::where('name', 'Pegawai Baru Tambahan Admin')->firstOrFail()->is_active);
        $this->assertTrue(Hash::check('AdminBaru2026', User::where('username', 'bpad')->firstOrFail()->password));
        $this->assertSame(6, User::count());
    }

    public function test_daily_recap_keeps_past_totals_after_employee_changes(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $date = '2026-07-06';
        $statuses = [];

        foreach (AttendanceMeta::bidang() as $bidang) {
            $employee = Employee::create(['name' => 'Pegawai '.$bidang, 'bidang' => $bidang, 'is_active' => true]);
            $statuses[$employee->id] = $bidang === 'ASET 2' ? 'SAKIT' : 'HADIR';
        }

        $this->actingAs($admin)->post(route('attendance.store-all'), [
            'attendance_date' => $date,
            'status' => $statuses,
        ])->assertSessionHasNoErrors();

        // Setelah tanggal itu: pegawai ASET 2 dinonaktifkan, dan ada pegawai baru.
        $sick = Employee::where('bidang', 'ASET 2')->firstOrFail();
        $this->actingAs($admin)->patch(route('employees.deactivate', $sick));
        Employee::create(['name' => 'Pegawai Datang Belakangan', 'bidang' => 'ASET 1', 'is_active' => true]);

        $response = $this->actingAs($admin)
            ->get(route('recap.index', ['date' => $date]))
            ->assertOk()
            ->assertSee('Pegawai ASET 2');

        $this->assertSame(5, $response->viewData('totalActive'));
        $this->assertSame(4, $response->viewData('hadir'));
        $this->assertSame(1, $response->viewData('counts')['SAKIT']);
    }

    public function test_daily_recap_counts_active_employees_of_unsubmitted_bidang(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        foreach (AttendanceMeta::bidang() as $bidang) {
            Employee::create(['name' => 'Pegawai '.$bidang, 'bidang' => $bidang, 'is_active' => true]);
        }

        $response = $this->actingAs($admin)->get(route('recap.index', ['date' => '2026-07-07']))->assertOk();

        $this->assertSame(5, $response->viewData('totalActive'));
    }
}
