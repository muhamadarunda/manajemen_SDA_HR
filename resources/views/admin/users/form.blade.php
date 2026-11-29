@extends('layouts.app')

@section('title', $user->exists ? 'Edit Pengguna' : 'Tambah Pengguna')

@section('breadcrumbs')
    <a href="{{ route('users.index') }}">Pengguna</a> / <span>{{ $user->exists ? $user->email : 'Baru' }}</span>
@endsection

@section('content')
<div class="card" style="max-width:640px;">
    <div class="card-header">
        <h2 class="card-title">{{ $user->exists ? 'Perbarui Akun Pengguna' : 'Buat Akun Pengguna Baru' }}</h2>
        <a href="{{ route('users.index') }}" class="btn btn-secondary btn-sm">Kembali</a>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}">
            @csrf
            @if($user->exists) @method('PUT') @endif

            <div class="form-group">
                <label class="form-label" for="name">Nama Lengkap <span class="required-mark">*</span></label>
                <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" class="form-control" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="email">Email <span class="required-mark">*</span></label>
                <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" class="form-control" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="role">Role Utama <span class="required-mark">*</span></label>
                <select id="role" name="role" class="form-control" required>
                    @foreach(App\Models\User::ROLES as $key => $label)
                        <option value="{{ $key }}" @selected(old('role', $user->role) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="password">Kata Sandi {{ $user->exists ? '(Kosongkan jika tidak diubah)' : '' }} @if(!$user->exists)<span class="required-mark">*</span>@endif</label>
                <input id="password" type="password" name="password" class="form-control" @if(!$user->exists) required @endif>
                <div class="form-help">Minimal 8 karakter, kombinasi huruf dan angka.</div>
            </div>

            <div class="form-group" style="padding:12px;background:var(--bg-subtle);border:1px solid var(--border-color);border-radius:6px;">
                <div style="font-weight:600;font-size:12px;margin-bottom:8px;">Kontrol Status &amp; Otorisasi Data Sensitif</div>
                <label style="display:flex;align-items:center;gap:8px;font-size:13px;margin-bottom:6px;">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active))>
                    <span>Akun Aktif (Dapat Login)</span>
                </label>
                <label style="display:flex;align-items:center;gap:8px;font-size:13px;margin-bottom:6px;">
                    <input type="checkbox" name="can_access_payroll" value="1" @checked(old('can_access_payroll', $user->can_access_payroll))>
                    <span>Otorisasi Eksplisit Akses Payroll (selain Payroll Officer)</span>
                </label>
                <label style="display:flex;align-items:center;gap:8px;font-size:13px;">
                    <input type="checkbox" name="can_access_biometrics" value="1" @checked(old('can_access_biometrics', $user->can_access_biometrics))>
                    <span>Otorisasi Eksplisit Akses Manajemen Biometrik (selain HR Manager)</span>
                </label>
            </div>

            <div class="mt-4 flex-gap">
                <button type="submit" class="btn btn-primary">Simpan Pengguna</button>
                <a href="{{ route('users.index') }}" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
