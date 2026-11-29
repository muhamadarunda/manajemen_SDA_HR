@extends('layouts.guest')

@section('title', 'Masuk Sistem')

@section('content')
    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('login.store') }}">
        @csrf

        <div class="form-group">
            <label class="form-label" for="email">Email Perusahaan <span class="required-mark">*</span></label>
            <input
                id="email"
                type="email"
                name="email"
                value="{{ old('email') }}"
                class="form-control"
                required
                autofocus
                autocomplete="username"
                placeholder="nama@hris.local"
            >
        </div>

        <div class="form-group">
            <label class="form-label" for="password">Kata Sandi <span class="required-mark">*</span></label>
            <input
                id="password"
                type="password"
                name="password"
                class="form-control"
                required
                autocomplete="current-password"
            >
        </div>

        <div class="form-group">
            <label style="display:flex;align-items:center;gap:8px;font-size:13px;cursor:pointer;">
                <input type="checkbox" name="remember" value="1">
                <span>Ingat sesi saya di perangkat ini</span>
            </label>
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%;padding:9px 14px;">
            Masuk ke Sistem
        </button>
    </form>

    <div class="mt-4" style="border-top:1px solid var(--border-color);padding-top:12px;font-size:12px;color:var(--text-muted);">
        Akses hanya untuk karyawan &amp; personel resmi perusahaan. Aktivitas masuk tercatat dalam log audit.
    </div>
@endsection
