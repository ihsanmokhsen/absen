@extends('layouts.app')

@section('title', 'Akun')

@section('content')
<div class="mb-4">
    <h1 class="h3 page-title mb-1">Akun</h1>
    <div class="text-secondary">Reset password akun bidang yang lupa password. Setelah direset, akun tersebut otomatis keluar dari perangkat yang sedang login.</div>
</div>

@unless (config('absensi.bidang_login_enabled'))
    <div class="alert alert-secondary">
        Saat ini hanya akun <strong>bpad</strong> yang bisa login. Akun bidang tetap tersimpan, tetapi login-nya dinonaktifkan.
        Untuk mengaktifkan lagi, ubah <code>BIDANG_LOGIN_ENABLED=true</code> di file <code>.env</code> server.
    </div>
@endunless

<div class="stat-card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Akun</th>
                    <th>Akses</th>
                    <th class="text-end">Password</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($users as $account)
                    @php($bag = $errors->getBag('reset_'.$account->id))
                    @php($isSelf = $account->is(auth()->user()))
                    <tr>
                        <td class="fw-semibold">{{ $account->name }}</td>
                        <td><code>{{ $account->username ?? $account->email }}</code></td>
                        <td>
                            @if ($account->isAdmin())
                                <span class="badge text-bg-primary">Admin utama</span>
                            @else
                                <span class="badge text-bg-light border">{{ $account->bidang ?? '-' }}</span>
                                @unless ($account->canLogin())
                                    <span class="badge text-bg-secondary">Login nonaktif</span>
                                @endunless
                            @endif
                        </td>
                        <td class="text-end">
                            @if ($isSelf)
                                <a class="btn btn-sm btn-outline-primary" href="{{ route('password.edit') }}">Ganti Password</a>
                            @else
                                <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#reset-{{ $account->id }}" aria-expanded="{{ $bag->any() ? 'true' : 'false' }}" aria-controls="reset-{{ $account->id }}">
                                    Reset Password
                                </button>
                            @endif
                        </td>
                    </tr>
                    @unless ($isSelf)
                        <tr class="collapse {{ $bag->any() ? 'show' : '' }}" id="reset-{{ $account->id }}">
                            <td colspan="4" class="bg-light">
                                <form method="POST" action="{{ route('accounts.reset-password', $account) }}" class="row g-2 align-items-start">
                                    @csrf
                                    @method('PUT')
                                    <div class="col-md-4">
                                        <label class="form-label small mb-1" for="password-{{ $account->id }}">Password baru untuk {{ $account->username ?? $account->email }}</label>
                                        <input id="password-{{ $account->id }}" type="password" name="password" class="form-control @if ($bag->has('password')) is-invalid @endif" autocomplete="new-password" minlength="8" required>
                                        @if ($bag->has('password'))
                                            <div class="invalid-feedback">{{ $bag->first('password') }}</div>
                                        @endif
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small mb-1" for="password-confirm-{{ $account->id }}">Ulangi password baru</label>
                                        <input id="password-confirm-{{ $account->id }}" type="password" name="password_confirmation" class="form-control" autocomplete="new-password" minlength="8" required>
                                    </div>
                                    <div class="col-md-4 d-flex flex-column justify-content-end">
                                        <div class="form-text mt-0 mb-1">Minimal 8 karakter, huruf dan angka.</div>
                                        <button class="btn btn-primary" type="submit">Simpan Password Baru</button>
                                    </div>
                                </form>
                            </td>
                        </tr>
                    @endunless
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
