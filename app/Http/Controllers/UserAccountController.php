<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\AttendanceMeta;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserAccountController extends Controller
{
    public function index(): View
    {
        $bidangOrder = array_flip(AttendanceMeta::bidang());

        $users = User::query()
            ->get()
            ->sortBy(fn (User $user) => [$user->isAdmin() ? 0 : 1, $bidangOrder[$user->bidang] ?? 99, $user->name])
            ->values();

        return view('accounts.index', ['users' => $users]);
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['password' => 'Untuk akun sendiri, gunakan menu Ganti Password.']);
        }

        $validated = $request->validateWithBag('reset_'.$user->id, [
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'password.confirmed' => 'Konfirmasi password baru tidak sama.',
        ], [
            'password' => 'password baru',
        ]);

        $user->forceFill(['password' => $validated['password']])->setRememberToken(null);
        $user->save();

        // Keluarkan sesi yang masih login dengan akun ini.
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }

        return redirect()
            ->route('accounts.index')
            ->with('success', 'Password akun '.($user->username ?? $user->email).' berhasil direset. Sampaikan password baru ke pemilik akun.');
    }
}
