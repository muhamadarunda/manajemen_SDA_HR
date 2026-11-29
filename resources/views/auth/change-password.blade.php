@extends('layouts.app')

@section('title', 'Ubah Kata Sandi')

@section('content')
<div class="card" style="max-width:560px;">
    <div class="card-header">
        <h2 class="card-title">Ubah Kata Sandi Akun</h2>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('password.update') }}">
            @csrf
            @method('PUT')

            <div class="form-group">
                <label class="form-label" for="current_password">Kata Sandi Saat Ini <span class="required-mark">*</span></label>
                <input id="current_password" type="password" name="current_password" class="form-control" required>
                @error('current_password') <div class="form-error">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="password">Kata Sandi Baru <span class="required-mark">*</span></label>
                <input id="password" type="password" name="password" class="form-control" required>
                <div class="form-help">Minimal 8 karakter dengan kombinasi huruf dan angka.</div>
                @error('password') <div class="form-error">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="password_confirmation">Konfirmasi Kata Sandi Baru <span class="required-mark">*</span></label>
                <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" required>
            </div>

            <button type="submit" class="btn btn-primary">Simpan Kata Sandi</button>
        </form>
    </div>
</div>
@endsection
