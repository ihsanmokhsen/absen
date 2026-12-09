<?php

namespace Tests\Feature;

use App\Models\AttendanceSubmission;
use App\Models\Employee;
use App\Models\User;
use App\Support\AttendanceMeta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FlowFixesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, Employee>
     */
    private function oneEmployeePerBidang(): array
    {
        $employees = [];

        foreach (AttendanceMeta::bidang() as $bidang) {
            $employees[$bidang] = Employee::create(['name' => 'Pegawai '.$bidang, 'bidang' => $bidang, 'is_active' => true]);
        }

        return $employees;
    }

    public function test_validation_messages_are_in_indonesian(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->from(route('employees.create'))
            ->post(route('employees.store'), ['name' => '', 'bidang' => ''])
            ->assertSessionHasErrors([
                'name' => 'Nama pegawai wajib diisi.',
                'bidang' => 'Bidang wajib diisi.',
            ]);

        $this->actingAs($admin)
            ->put(route('password.update'), [
                'current_password' => 'password',
                'password' => 'pendek1',
                'password_confirmation' => 'pendek1',
            ])
            ->assertSessionHasErrors(['password' => 'Password baru minimal 8 karakter.']);

        $this->actingAs($admin)
            ->followingRedirects()
            ->from(route('employees.create'))
            ->post(route('employees.store'), ['name' => '', 'bidang' => ''])
            ->assertDontSee('validation.');
    }

    public function test_admin_dashboard_has_per_bidang_save_and_it_only_marks_that_bidang(): void
    {
        $employees = $this->oneEmployeePerBidang();
        $admin = User::factory()->create(['is_admin' => true]);
        $aset2User = User::factory()->create(['is_admin' => false, 'bidang' => 'ASET 2']);
        $date = '2026-07-08';

        $this->actingAs($admin)
            ->get(route('dashboard', ['date' => $date]))
            ->assertSee('Submit SEKRETARIAT')
            ->assertSee('Submit Semua Bidang');

        $sekretariat = $employees['SEKRETARIAT'];
        $this->actingAs($admin)->post(route('attendance.store'), [
            'attendance_date' => $date,
            'bidang' => 'SEKRETARIAT',
            'status' => [$sekretariat->id => 'SAKIT'],
            'redirect_to' => 'dashboard',
        ])->assertRedirect(route('dashboard', ['bidang' => 'SEKRETARIAT']));

        $this->assertSame(['SEKRETARIAT'], AttendanceSubmission::whereDate('attendance_date', $date)->pluck('bidang')->all());

        // Bidang lain masih bisa submit sendiri.
        $this->actingAs($aset2User)->post(route('attendance.store'), [
            'attendance_date' => $date,
            'bidang' => 'ASET 2',
            'status' => [$employees['ASET 2']->id => 'CUTI'],
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('attendance_submissions', ['bidang' => 'ASET 2', 'submitted_by' => $aset2User->id]);

        $this->actingAs($admin)
            ->get(route('dashboard', ['date' => $date]))
            ->assertSee('Simpan Koreksi SEKRETARIAT');
    }

    public function test_viewing_recap_or_status_does_not_change_input_date(): void
    {
        $this->oneEmployeePerBidang();
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)->get(route('dashboard', ['date' => '2026-07-10']));

        $this->actingAs($admin)
            ->get(route('recap.index', ['date' => '2026-07-01']))
            ->assertViewHas('date', '2026-07-01');
        $this->actingAs($admin)
            ->get(route('submissions.index', ['date' => '2026-07-02']))
            ->assertViewHas('date', '2026-07-02');

        $this->actingAs($admin)->get(route('attendance.index'))->assertViewHas('date', '2026-07-10');
        $this->actingAs($admin)->get(route('dashboard'))->assertViewHas('date', '2026-07-10');

        // Tanpa tanggal di URL, halaman rekap mengikuti tanggal aktif.
        $this->actingAs($admin)->get(route('recap.index'))->assertViewHas('date', '2026-07-10');
    }

    public function test_attendance_cannot_be_submitted_for_future_date(): void
    {
        $employees = $this->oneEmployeePerBidang();
        $bidangUser = User::factory()->create(['is_admin' => false, 'bidang' => 'ASET 1']);
        $admin = User::factory()->create(['is_admin' => true]);
        $tomorrow = now(config('app.timezone'))->addDay()->toDateString();

        $this->actingAs($bidangUser)->post(route('attendance.store'), [
            'attendance_date' => $tomorrow,
            'bidang' => 'ASET 1',
            'status' => [$employees['ASET 1']->id => 'HADIR'],
        ])->assertSessionHasErrors(['attendance_date' => 'Tanggal absensi tidak boleh melebihi hari ini.']);

        $this->actingAs($admin)->post(route('attendance.store-all'), [
            'attendance_date' => $tomorrow,
            'status' => collect($employees)->mapWithKeys(fn (Employee $e) => [$e->id => 'HADIR'])->all(),
        ])->assertSessionHasErrors('attendance_date');

        $this->actingAs($bidangUser)
            ->get(route('attendance.index', ['date' => $tomorrow]))
            ->assertSessionHasErrors('date');

        $this->assertDatabaseCount('attendance_submissions', 0);

        // Hari ini tetap bisa.
        $this->actingAs($bidangUser)->post(route('attendance.store'), [
            'attendance_date' => now(config('app.timezone'))->toDateString(),
            'bidang' => 'ASET 1',
            'status' => [$employees['ASET 1']->id => 'HADIR'],
        ])->assertSessionHasNoErrors();
    }

    public function test_past_incomplete_date_shows_purge_warning(): void
    {
        $employees = $this->oneEmployeePerBidang();
        $bidangUser = User::factory()->create(['is_admin' => false, 'bidang' => 'ASET 1']);
        $admin = User::factory()->create(['is_admin' => true]);
        $yesterday = now(config('app.timezone'))->subDay()->toDateString();

        $this->actingAs($bidangUser)->post(route('attendance.store'), [
            'attendance_date' => $yesterday,
            'bidang' => 'ASET 1',
            'status' => [$employees['ASET 1']->id => 'HADIR'],
        ])->assertSessionHasNoErrors();

        $this->actingAs($admin)
            ->get(route('dashboard', ['date' => $yesterday]))
            ->assertSee('Tanggal ini sudah lewat dan belum lengkap.')
            ->assertSee('SEKRETARIAT, PENDAPATAN 1, PENDAPATAN 2, ASET 2');
        $this->actingAs($admin)
            ->get(route('attendance.index', ['date' => $yesterday, 'bidang' => 'ASET 1']))
            ->assertSee('dihapus otomatis pukul 00:05', false);

        // Hari ini tidak perlu peringatan.
        $this->actingAs($admin)
            ->get(route('dashboard', ['date' => now(config('app.timezone'))->toDateString()]))
            ->assertDontSee('Tanggal ini sudah lewat dan belum lengkap.');
    }

    public function test_bidang_without_active_employees_does_not_block_completeness(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $date = '2026-07-08';
        $statuses = [];

        // ASET 2 tidak punya pegawai aktif.
        foreach (['SEKRETARIAT', 'PENDAPATAN 1', 'PENDAPATAN 2', 'ASET 1'] as $bidang) {
            $employee = Employee::create(['name' => 'Pegawai '.$bidang, 'bidang' => $bidang, 'is_active' => true]);
            $statuses[$bidang] = $employee;

            $this->actingAs($admin)->post(route('attendance.store'), [
                'attendance_date' => $date,
                'bidang' => $bidang,
                'status' => [$employee->id => 'HADIR'],
            ])->assertSessionHasNoErrors();
        }

        $this->artisan('attendance:purge-incomplete')
            ->expectsOutputToContain('Tidak ada data absensi tidak lengkap')
            ->assertSuccessful();
        $this->assertDatabaseCount('attendance_records', 4);

        $this->actingAs($admin)
            ->get(route('recap.index', ['date' => $date]))
            ->assertViewHas('allSubmitted', true);

        $monthly = $this->actingAs($admin)->get(route('monthly-recap.index', ['month' => '2026-07']));
        $this->assertSame(1, $monthly->viewData('summary')['submitted_days']);

        $this->actingAs($admin)
            ->get(route('dashboard', ['date' => $date]))
            ->assertSee('Semua bidang sudah submit');
    }

    public function test_purge_still_removes_date_missing_a_bidang_with_employees(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $employees = $this->oneEmployeePerBidang();

        foreach (['SEKRETARIAT', 'PENDAPATAN 1', 'PENDAPATAN 2', 'ASET 1'] as $bidang) {
            $this->actingAs($admin)->post(route('attendance.store'), [
                'attendance_date' => '2026-07-08',
                'bidang' => $bidang,
                'status' => [$employees[$bidang]->id => 'HADIR'],
            ])->assertSessionHasNoErrors();
        }

        $this->artisan('attendance:purge-incomplete')
            ->expectsOutputToContain('1 tanggal tidak lengkap dihapus')
            ->assertSuccessful();
        $this->assertDatabaseCount('attendance_records', 0);
    }

    public function test_dashboard_has_start_attendance_button(): void
    {
        $this->oneEmployeePerBidang();
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertSee('id="startAttendanceBtn"', false)
            ->assertSee('Mulai Absen');
    }

    public function test_monthly_recap_shows_per_date_employee_and_absence_totals(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $employees = $this->oneEmployeePerBidang();
        $extra = Employee::create(['name' => 'Pegawai Tambahan', 'bidang' => 'ASET 1', 'is_active' => true]);

        $submit = function (string $date, array $overrides) use ($admin, $employees, $extra): void {
            $status = collect($employees)->mapWithKeys(fn (Employee $e) => [$e->id => 'HADIR'])->all();
            $status[$extra->id] = 'HADIR';

            $this->actingAs($admin)->post(route('attendance.store-all'), [
                'attendance_date' => $date,
                'status' => array_replace($status, $overrides),
            ])->assertSessionHasNoErrors();
        };

        $submit('2026-07-06', [$employees['SEKRETARIAT']->id => 'SAKIT', $extra->id => 'CUTI']);
        $submit('2026-07-07', [$employees['ASET 2']->id => 'TERLAMBAT']);

        $response = $this->actingAs($admin)
            ->get(route('monthly-recap.index', ['month' => '2026-07']))
            ->assertOk()
            ->assertSee('Rekap per Tanggal')
            ->assertSee('Total Keterangan');

        $daily = $response->viewData('dailyRows')->keyBy('date');
        $this->assertSame(6, $daily['2026-07-06']['employees']);
        $this->assertSame(1, $daily['2026-07-06']['counts']['SAKIT']);
        $this->assertSame(1, $daily['2026-07-06']['counts']['CUTI']);
        $this->assertSame(2, $daily['2026-07-06']['absence_total']);
        $this->assertSame(1, $daily['2026-07-07']['absence_total']);

        $csv = $this->actingAs($admin)
            ->get(route('monthly-recap.index', ['month' => '2026-07', 'export' => 'csv']))
            ->streamedContent();
        $this->assertStringContainsString('REKAP PER TANGGAL', $csv);
        $this->assertStringContainsString('2026-07-06,6,1,0,1,0,0,0,2', $csv);
    }
}
