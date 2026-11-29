@extends('layouts.app')

@section('title', 'Konfigurasi Lokasi: ' . $workLocation->name)

@section('breadcrumbs')
    <a href="{{ route('work-locations.index') }}">Lokasi Kerja</a> / <span>{{ $workLocation->code }}</span>
@endsection

@push('scripts')
    @vite(['resources/js/location-helper.js'])
@endpush

@section('content')
<div class="card" style="max-width:680px;">
    <div class="card-header">
        <h2 class="card-title">Konfigurasi Geofence — {{ $workLocation->name }}</h2>
        <a href="{{ route('work-locations.index') }}" class="btn btn-secondary btn-sm">Kembali</a>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('work-locations.update', $workLocation) }}">
            @csrf
            @method('PUT')

            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="code">Kode Lokasi <span class="required-mark">*</span></label>
                    <input id="code" type="text" name="code" value="{{ old('code', $workLocation->code) }}" class="form-control" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="name">Nama Lokasi <span class="required-mark">*</span></label>
                    <input id="name" type="text" name="name" value="{{ old('name', $workLocation->name) }}" class="form-control" required>
                </div>

                <div class="form-group full-width">
                    <label class="form-label" for="address">Alamat</label>
                    <input id="address" type="text" name="address" value="{{ old('address', $workLocation->address) }}" class="form-control">
                </div>

                <div class="form-group">
                    <label class="form-label" for="latitude">Latitude</label>
                    <input id="latitude" type="number" step="0.0000001" name="latitude" value="{{ old('latitude', $workLocation->latitude) }}" class="form-control">
                </div>

                <div class="form-group">
                    <label class="form-label" for="longitude">Longitude</label>
                    <input id="longitude" type="number" step="0.0000001" name="longitude" value="{{ old('longitude', $workLocation->longitude) }}" class="form-control">
                </div>

                <div class="form-group full-width">
                    <button id="btn-fetch-current-location" type="button" class="btn btn-secondary btn-sm" style="width:fit-content;">Ambil Koordinat Browser Saat Ini</button>
                    <div id="gps-helper-status" class="form-help">Klik tombol di atas untuk mengisi koordinat dari GPS browser Anda saat ini.</div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="geofence_radius_meters">Radius Geofence (meter) <span class="required-mark">*</span></label>
                    <input id="geofence_radius_meters" type="number" name="geofence_radius_meters" value="{{ old('geofence_radius_meters', $workLocation->geofence_radius_meters) }}" class="form-control" required min="20" max="5000">
                </div>

                <div class="form-group">
                    <label class="form-label" for="max_gps_accuracy_meters">Akurasi GPS Maksimum (meter) <span class="required-mark">*</span></label>
                    <input id="max_gps_accuracy_meters" type="number" name="max_gps_accuracy_meters" value="{{ old('max_gps_accuracy_meters', $workLocation->max_gps_accuracy_meters) }}" class="form-control" required min="10" max="1000">
                </div>

                <div class="form-group full-width">
                    <label style="display:flex;align-items:center;gap:8px;font-size:13px;">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $workLocation->is_active))>
                        <span>Lokasi Kerja Aktif</span>
                    </label>
                </div>
            </div>

            <div class="mt-4 flex-gap">
                <button type="submit" class="btn btn-primary">Simpan Konfigurasi</button>
                <a href="{{ route('work-locations.index') }}" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
