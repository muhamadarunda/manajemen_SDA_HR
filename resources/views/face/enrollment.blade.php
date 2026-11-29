@extends('layouts.app')

@section('title', 'Registrasi Wajah Biometrik')

@push('scripts')
    @vite(['resources/js/face-enrollment.js'])
@endpush

@section('content')
<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Status Profil Wajah</h2>
            @if($faceProfile)
                @php
                    $statusBadge = match($faceProfile->status) {
                        'active' => 'badge-success',
                        'needs_reregistration' => 'badge-warning',
                        default => 'badge-danger',
                    };
                @endphp
                <span class="badge {{ $statusBadge }}">{{ ucfirst(str_replace('_', ' ', $faceProfile->status)) }}</span>
            @else
                <span class="badge badge-neutral">Belum Terdaftar</span>
            @endif
        </div>
        <div class="card-body">
            <table class="data-table mb-4">
                <tr><th style="width:170px;">Karyawan</th><td>{{ $employee->full_name }} ({{ $employee->employee_code }})</td></tr>
                <tr><th>Versi Model Aktif</th><td class="font-mono" style="font-size:12px;">{{ $modelVersion }}</td></tr>
                <tr><th>Terakhir Terdaftar</th><td>{{ $faceProfile?->enrolled_at?->format('d M Y H:i') ?? '-' }}</td></tr>
                <tr><th>Versi Persetujuan</th><td>{{ $faceProfile?->consent_version ?? $consentVersion }}</td></tr>
                @if($faceProfile?->status === 'revoked')
                    <tr><th>Alasan Pencabutan</th><td style="color:var(--danger);">{{ $faceProfile->revocation_reason }}</td></tr>
                @endif
            </table>

            <div class="alert alert-info" style="font-size:13px;">
                <strong>Penjelasan Pemrosesan Data Biometrik ({{ $consentVersion }}):</strong>
                <ul style="margin:6px 0 0 18px;padding:0;">
                    <li>Browser mengekstrak 3 vektor fitur wajah (128 dimensi) secara lokal tanpa mengirim atau menyimpan foto mentah kamera Anda.</li>
                    <li>Vektor dienkripsi oleh server menggunakan kunci aplikasi (Laravel Crypt) dan hanya digunakan untuk verifikasi 1:1 saat absensi Anda sendiri.</li>
                    <li>Pendaftaran dan pencabutan tercatat dalam log audit. Jika mengalami kendala kamera, hubungi HR untuk koreksi absensi.</li>
                </ul>
            </div>

            <div class="form-group">
                <label style="display:flex;align-items:flex-start;gap:8px;font-size:13px;cursor:pointer;">
                    <input id="biometric-consent" type="checkbox" style="margin-top:3px;">
                    <span>Saya memahami penjelasan di atas dan menyetujui pendaftaran template wajah saya untuk keperluan absensi perusahaan.</span>
                </label>
            </div>
        </div>
    </div>

    <div class="card" id="face-enrollment-app" data-submit-url="{{ route('face.enrollment.store') }}">
        <div class="card-header">
            <h2 class="card-title">Pengambilan 3 Sampel Wajah</h2>
            <div class="flex-gap">
                <span id="sample-badge-1" class="badge badge-neutral">Sampel 1: Belum</span>
                <span id="sample-badge-2" class="badge badge-neutral">Sampel 2: Belum</span>
                <span id="sample-badge-3" class="badge badge-neutral">Sampel 3: Belum</span>
            </div>
        </div>
        <div class="card-body">
            <div class="mb-2">
                <div class="flex-between" style="font-size:12px;margin-bottom:4px;">
                    <span id="model-progress-text">Menyiapkan pemuatan model lokal...</span>
                </div>
                <div class="progress-bar-track">
                    <div id="model-progress-fill" class="progress-bar-fill"></div>
                </div>
            </div>

            <div class="camera-stage mt-2">
                <video id="enrollment-video" playsinline muted></video>
                <div class="camera-guide-oval"></div>
            </div>

            <div id="enrollment-feedback" class="alert alert-info mt-2" style="display:none;"></div>

            <div class="mt-4 flex-gap">
                <button id="btn-open-camera" type="button" class="btn btn-secondary" disabled>Buka Kamera</button>
                <button id="btn-capture-sample" type="button" class="btn btn-primary" disabled>Ambil Sampel Wajah</button>
                <button id="btn-reset-samples" type="button" class="btn btn-secondary" disabled>Ulangi</button>
                <button id="btn-submit-enrollment" type="button" class="btn btn-success" disabled>Simpan Profil Wajah</button>
            </div>
        </div>
    </div>
</div>
@endsection
