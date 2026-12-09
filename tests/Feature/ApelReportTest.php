<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApelReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_apel_report_shows_counts_per_bidang_and_total(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $date = '2026-07-08';

        $sek1 = Employee::create(['name' => 'Ani Sekretariat, SE', 'bidang' => 'SEKRETARIAT', 'is_active' => true]);
        $sek2 = Employee::create(['name' => 'Budi Sekretariat', 'bidang' => 'SEKRETARIAT', 'is_active' => true]);
        $sek3 = Employee::create(['name' => 'Citra Sekretariat', 'bidang' => 'SEKRETARIAT', 'is_active' => true]);
        $aset = Employee::create(['name' => 'Dodi Aset', 'bidang' => 'ASET 1', 'is_active' => true]);
        Employee::create(['name' => 'Eka Pendapatan', 'bidang' => 'PENDAPATAN 1', 'is_active' => true]);

        $this->actingAs($admin)->post(route('attendance.store'), [
            'attendance_date' => $date,
            'bidang' => 'SEKRETARIAT',
            'status' => [$sek1->id => 'SAKIT', $sek2->id => 'HADIR', $sek3->id => 'TERLAMBAT'],
        ])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('attendance.store'), [
            'attendance_date' => $date,
            'bidang' => 'ASET 1',
            'status' => [$aset->id => 'CUTI'],
        ])->assertSessionHasNoErrors();

        $response = $this->actingAs($admin)
            ->get(route('apel-report.index', ['date' => $date]))
            ->assertOk()
            ->assertSee('APEL HARI/TANGGAL')
            ->assertSee('PENDA II')
            ->assertSee('Belum submit')
            ->assertSee('Ani Sekretariat')
            ->assertDontSee('Ani Sekretariat, SE');

        $sections = $response->viewData('sections')->keyBy('label');
        $this->assertSame(3, $sections['SEK']['jumlah']);
        $this->assertSame(1, $sections['SEK']['hadir']);
        $this->assertSame(2, $sections['SEK']['kurang']);
        $this->assertSame(1, $sections['SEK']['counts']['SAKIT']);
        $this->assertSame(1, $sections['SEK']['counts']['TERLAMBAT']);
        $this->assertSame(1, $sections['ASET I']['counts']['CUTI']);
        $this->assertSame(1, $sections['PENDA I']['jumlah']);
        $this->assertFalse($sections['PENDA I']['submitted']);

        $total = $response->viewData('total');
        $this->assertSame(5, $total['jumlah']);
        $this->assertSame(1, $total['hadir']);
        $this->assertSame(1, $total['counts']['CUTI']);
        $this->assertFalse($total['submitted']);
        // Bidang tanpa pegawai aktif dianggap lengkap.
        $this->assertTrue($sections['ASET II']['submitted']);
        $this->assertSame(['PENDAPATAN 1'], $response->viewData('missingBidang'));
    }

    public function test_apel_report_is_admin_only_and_linked_from_dashboard(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $bidang = User::factory()->create(['is_admin' => false, 'bidang' => 'ASET 1']);

        $this->actingAs($admin)->get(route('dashboard'))->assertSee(route('apel-report.index', ['date' => now(config('app.timezone'))->toDateString()]), false);
        $this->actingAs($bidang)->get(route('apel-report.index'))->assertForbidden();
    }
}
