<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SingleAdminModeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['absensi.bidang_login_enabled' => false]);
    }

    public function test_bidang_account_cannot_login_when_disabled(): void
    {
        User::factory()->create(['username' => 'aset1', 'is_admin' => false, 'bidang' => 'ASET 1', 'password' => 'aset1']);

        $this->post(route('login.store'), ['login' => 'aset1', 'password' => 'aset1'])
            ->assertSessionHasErrors(['login' => 'Akun bidang sedang dinonaktifkan. Silakan login dengan akun bpad.']);

        $this->assertGuest();
    }

    public function test_wrong_password_for_bidang_still_shows_generic_error(): void
    {
        User::factory()->create(['username' => 'aset1', 'is_admin' => false, 'bidang' => 'ASET 1', 'password' => 'aset1']);

        $this->post(route('login.store'), ['login' => 'aset1', 'password' => 'salah'])
            ->assertSessionHasErrors(['login' => 'Akun atau password tidak sesuai.']);
    }

    public function test_admin_bpad_can_still_login(): void
    {
        User::factory()->create(['username' => 'bpad', 'is_admin' => true, 'password' => 'bpad1']);

        $this->post(route('login.store'), ['login' => 'bpad', 'password' => 'bpad1'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
    }

    public function test_logged_in_bidang_session_is_kicked_out(): void
    {
        $bidang = User::factory()->create(['is_admin' => false, 'bidang' => 'ASET 1']);

        $this->actingAs($bidang)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_accounts_page_shows_disabled_status(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        User::factory()->create(['is_admin' => false, 'bidang' => 'ASET 1']);

        $this->actingAs($admin)
            ->get(route('accounts.index'))
            ->assertOk()
            ->assertSee('Login nonaktif')
            ->assertSee('BIDANG_LOGIN_ENABLED=true');
    }

    public function test_bidang_login_works_again_when_enabled(): void
    {
        config(['absensi.bidang_login_enabled' => true]);
        User::factory()->create(['username' => 'aset1', 'is_admin' => false, 'bidang' => 'ASET 1', 'password' => 'aset1']);

        $this->post(route('login.store'), ['login' => 'aset1', 'password' => 'aset1'])
            ->assertRedirect(route('dashboard'));
    }
}
