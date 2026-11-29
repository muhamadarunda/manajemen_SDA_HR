@extends('layouts.app')

@section('title', 'Pengaturan Sistem')

@section('content')
<div class="card" style="max-width:760px;">
    <div class="card-header">
        <h2 class="card-title">Konfigurasi Kebijakan Sistem &amp; Keamanan</h2>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('settings.update') }}">
            @csrf
            @method('PUT')

            <div class="form-grid">
                <div class="section-divider" style="border-top:none;padding-top:0;margin-top:0;">Identitas Perusahaan</div>
                <div class="form-group full-width">
                    <label class="form-label" for="company_name">Nama Perusahaan <span class="required-mark">*</span></label>
                    <input id="company_name" type="text" name="company_name" value="{{ old('company_name', $settings['company_name'] ?? 'PT Manufaktur Nusantara') }}" class="form-control" required>
                </div>

                <div class="section-divider">Pengaturan Verifikasi Wajah (Biometrik)</div>
                <div class="form-group">
                    <label class="form-label" for="face_verification_threshold">Ambang Batas Jarak Euclidean <span class="required-mark">*</span></label>
                    <input id="face_verification_threshold" type="number" step="0.01" min="0.30" max="0.85" name="face_verification_threshold" value="{{ old('face_verification_threshold', $settings['face_verification_threshold'] ?? '0.60') }}" class="form-control" required>
                    <div class="form-help">Default: 0.60. Nilai lebih kecil lebih ketat.</div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="face_model_version">Versi Model Aktif <span class="required-mark">*</span></label>
                    <input id="face_model_version" type="text" name="face_model_version" value="{{ old('face_model_version', $settings['face_model_version'] ?? 'vladmandic-faceapi-1.7.15-tiny320') }}" class="form-control" required>
                    <div class="form-help">Perubahan versi menandai profil lama untuk registrasi ulang.</div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="face_consent_version">Versi Persetujuan Biometrik <span class="required-mark">*</span></label>
                    <input id="face_consent_version" type="text" name="face_consent_version" value="{{ old('face_consent_version', $settings['face_consent_version'] ?? 'v1.0') }}" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="biometric_retention_days">Kebijakan Retensi Data (Hari) <span class="required-mark">*</span></label>
                    <input id="biometric_retention_days" type="number" min="30" max="3650" name="biometric_retention_days" value="{{ old('biometric_retention_days', $settings['biometric_retention_days'] ?? '365') }}" class="form-control" required>
                </div>

                <div class="section-divider">Pengaturan Default Geofencing GPS</div>
                <div class="form-group">
                    <label class="form-label" for="default_geofence_radius">Radius Geofence Default (meter) <span class="required-mark">*</span></label>
                    <input id="default_geofence_radius" type="number" min="20" max="5000" name="default_geofence_radius" value="{{ old('default_geofence_radius', $settings['default_geofence_radius'] ?? '150') }}" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="default_max_gps_accuracy">Batas Akurasi GPS Default (meter) <span class="required-mark">*</span></label>
                    <input id="default_max_gps_accuracy" type="number" min="10" max="1000" name="default_max_gps_accuracy" value="{{ old('default_max_gps_accuracy', $settings['default_max_gps_accuracy'] ?? '100') }}" class="form-control" required>
                </div>

                <div class="section-divider">Parameter Default Simulasi Payroll</div>
                <div class="form-group">
                    <label class="form-label" for="default_overtime_hourly_rate">Tarif Lembur Per Jam (Rp) <span class="required-mark">*</span></label>
                    <input id="default_overtime_hourly_rate" type="number" min="0" step="100" name="default_overtime_hourly_rate" value="{{ old('default_overtime_hourly_rate', $settings['default_overtime_hourly_rate'] ?? '25000') }}" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="default_absence_daily_deduction">Potongan Alpa Per Hari (Rp) <span class="required-mark">*</span></label>
                    <input id="default_absence_daily_deduction" type="number" min="0" step="100" name="default_absence_daily_deduction" value="{{ old('default_absence_daily_deduction', $settings['default_absence_daily_deduction'] ?? '100000') }}" class="form-control" required>
                </div>
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-primary">Simpan Pengaturan</button>
            </div>
        </form>
    </div>
</div>
@endsection
