@extends('layouts.app')

@section('title', 'Ganti Password')

@section('content')
<div class="mb-4">
    <h1 class="h3 page-title mb-1">Ganti Password</h1>
    <div class="text-secondary">Akun {{ auth()->user()->username ?? auth()->user()->email }}. Gunakan minimal 8 karakter berisi huruf dan angka.</div>
</div>

<div class="stat-card p-4" style="max-width: 520px;">
    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        @method('PUT')

        <div class="mb-3">
            <label for="current_password" class="form-label">Password lama</label>
            <input id="current_password" type="password" name="current_password" class="form-control @error('current_password') is-invalid @enderror" autocomplete="current-password" required>
            @error('current_password')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="password" class="form-label">Password baru</label>
            <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" autocomplete="new-password" minlength="8" required>
            @error('password')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-4">
            <label for="password_confirmation" class="form-label">Ulangi password baru</label>
            <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" autocomplete="new-password" minlength="8" required>
        </div>

        <button type="submit" class="btn btn-primary">Simpan Password</button>
    </form>
</div>
@endsection
