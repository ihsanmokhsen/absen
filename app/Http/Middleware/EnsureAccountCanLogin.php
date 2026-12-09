<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountCanLogin
{
    /**
     * Keluarkan akun bidang yang masih login ketika login bidang dinonaktifkan.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->canLogin()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->withErrors(['login' => 'Akun bidang sedang dinonaktifkan. Silakan login dengan akun bpad.']);
        }

        return $next($request);
    }
}
