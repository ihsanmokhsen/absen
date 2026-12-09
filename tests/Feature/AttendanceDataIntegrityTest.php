<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\AttendanceSubmission;
use App\Models\Employee;
use App\Models\User;
use App\Support\AttendanceMeta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceDataIntegrityTest extends TestCase
{
    use RefreshDatabase;

    private const DATE = '2026-07-06';

    /**
     * @return array<string, Employee>
     */
    private function oneEmployeePerBidang(): array
    {
        $employees = [];

        foreach (AttendanceMeta::bidang() as $bidang) {
            $employees[$bidang] = Employee::create([
                'name' => 'Pegawai '.$bidang,
                'bidang' => $bidang,
                'is_active' => true,
            ]);
        }

        return $employees;
    }

    private function submitAllAsAdmin(User $admin, array $employees, string $date = self::DATE): void
    {
        $this->actingAs($admin)->post(route('attendance.store-all'), [
            'attendance_date' => $date,
            'status' => collect($employees)->mapWithKeys(fn (Employee $e) => [$e->id => 'HADIR'])->all(),
        ])->assertSessionHasNoErrors();
    }

    public function test_submit_all_keeps_bidang_notes_and_original_submitter(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $bidangUser = User::factory()->create(['is_admin' => false, 'bidang' => 'ASET 1']);
        $employees = $this->oneEmployeePerBidang();
        $aset1 = $employees['ASET 1'];
        $sekretariat = $employees['SEKRETARIAT'];

        $this->actingAs($bidangUser)->post(route('attendance.store'), [
            'attendance_date' => self::DATE,
            'bidang' => 'ASET 1',
            'status' => [$aset1->id => 'HADIR'],
            'note' => [$aset1->id => 'Datang dari lapangan'],
        ])->assertSessionHasNoErrors();
        $sekretariat->attendanceRecords()->create([
            'attendance_date' => self::DATE,
            'status' => 'IZIN_PAGI',
            'note' => 'Ke dokter',
        ]);

        $this->submitAllAsAdmin($admin, $employees);

        $this->assertDatabaseHas('attendance_records', [
            'employee_id' => $aset1->id,
            'status' => 'HADIR',
            'note' => 'Datang dari lapangan',
        ]);
        // Status diubah admin, keterangan lama tidak relevan lagi.
        $this->assertDatabaseHas('attendance_records', [
            'employee_id' => $sekretariat->id,
            'status' => 'HADIR',
            'note' => null,
        ]);
        $this->assertDatabaseHas('attendance_submissions', ['bidang' => 'ASET 1', 'submitted_by' => $bidangUser->id]);
        $this->assertDatabaseHas('attendance_submissions', ['bidang' => 'ASET 2', 'submitted_by' => $admin->id]);
        $this->assertDatabaseCount('attendance_records', 5);
    }

    public function test_monthly_recap_keeps_deactivated_and_moved_employees_history(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $employees = $this->oneEmployeePerBidang();
        $this->submitAllAsAdmin($admin, $employees);

        $retired = $employees['ASET 2'];
        $moved = $employees['PENDAPATAN 1'];

        $this->actingAs($admin)->patch(route('employees.deactivate', $retired))->assertRedirect();
        $this->actingAs($admin)->put(route('employees.update', $moved), [
            'name' => $moved->name,
            'bidang' => 'ASET 1',
            'is_active' => '1',
        ])->assertRedirect();

        $response = $this->actingAs($admin)
            ->get(route('monthly-recap.index', ['month' => '2026-07']))
            ->assertOk()
            ->assertSee('Pegawai ASET 2')
            ->assertSee('Nonaktif');

        $rows = $response->viewData('rows')->keyBy(fn (array $row) => $row['employee']->id);
        $this->assertSame(1, $rows[$retired->id]['counts']['HADIR']);
        $this->assertSame(1, $rows[$moved->id]['counts']['HADIR']);
    }

    public function test_monthly_recap_hides_inactive_employee_without_records(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        Employee::create(['name' => 'Pegawai Lama Sekali', 'bidang' => 'ASET 1', 'is_active' => false]);

        $this->actingAs($admin)
            ->get(route('monthly-recap.index', ['month' => '2026-07']))
            ->assertOk()
            ->assertDontSee('Pegawai Lama Sekali');
    }

    public function test_dashboard_tells_how_many_bidang_have_submitted(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $employees = $this->oneEmployeePerBidang();

        $this->actingAs($admin)
            ->get(route('dashboard', ['date' => self::DATE]))
            ->assertSee('0 dari 5 bidang sudah submit');

        $this->submitAllAsAdmin($admin, $employees);

        $this->actingAs($admin)
            ->get(route('dashboard', ['date' => self::DATE]))
            ->assertSee('Semua bidang sudah submit');
    }
}
