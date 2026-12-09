<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_is_locked_after_too_many_failed_attempts(): void
    {
        User::factory()->create(['username' => 'aset1', 'password' => 'benar123']);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.store'), ['login' => 'aset1', 'password' => 'salah'])
                ->assertSessionHasErrors(['login' => 'Akun atau password tidak sesuai.']);
        }

        $this->post(route('login.store'), ['login' => 'aset1', 'password' => 'benar123'])
            ->assertSessionHasErrors('login');
        $this->assertGuest();
        $this->assertStringContainsString('Terlalu banyak percobaan login', session('errors')->first('login'));
    }

    public function test_successful_login_resets_failed_attempts(): void
    {
        User::factory()->create(['username' => 'aset1', 'password' => 'benar123']);

        for ($i = 0; $i < 4; $i++) {
            $this->post(route('login.store'), ['login' => 'aset1', 'password' => 'salah']);
        }

        $this->post(route('login.store'), ['login' => 'aset1', 'password' => 'benar123'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    public function test_user_can_change_password(): void
    {
        $user = User::factory()->create(['is_admin' => false, 'bidang' => 'ASET 1', 'password' => 'aset1']);

        $this->actingAs($user)->get(route('password.edit'))->assertOk()->assertSee('Ganti Password');

        $this->actingAs($user)
            ->put(route('password.update'), [
                'current_password' => 'aset1',
                'password' => 'PasswordBaru2026',
                'password_confirmation' => 'PasswordBaru2026',
            ])
            ->assertRedirect(route('password.edit'))
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('PasswordBaru2026', $user->fresh()->password));
    }

    public function test_change_password_rejects_wrong_current_or_weak_password(): void
    {
        $user = User::factory()->create(['password' => 'bpad1']);

        $this->actingAs($user)
            ->put(route('password.update'), [
                'current_password' => 'salah',
                'password' => 'PasswordBaru2026',
                'password_confirmation' => 'PasswordBaru2026',
            ])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($user)
            ->put(route('password.update'), [
                'current_password' => 'bpad1',
                'password' => 'pendek',
                'password_confirmation' => 'pendek',
            ])
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('bpad1', $user->fresh()->password));
    }

    public function test_guest_cannot_open_change_password(): void
    {
        $this->get(route('password.edit'))->assertRedirect(route('login'));
    }
}
