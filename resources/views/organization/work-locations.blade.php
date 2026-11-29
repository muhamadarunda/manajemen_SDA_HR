@extends('layouts.app')

@section('title', 'Lokasi Kerja & Geofencing GPS')

@push('scripts')
    @vite(['resources/js/location-helper.js'])
@endpush

@section('content')
<div class="alert alert-info">
    <strong>Catatan Konfigurasi GPS:</strong> Sistem tidak mengisi koordinat pabrik secara fiktif. Konfigurasikan koordinat lokasi kerja yang sebenarnya (atau gunakan tombol <em>Ambil Koordinat Browser Saat Ini</em>) sebelum karyawan melakukan absensi GPS.
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Daftar Lokasi Kerja</h2>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Lokasi</th>
                            <th>Koordinat</th>
                            <th>Radius / Akurasi Maks</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($locations as $loc)
                            <tr>
                                <td class="font-mono">{{ $loc->code }}</td>
                                <td>
                                    <div style="font-weight:600;">{{ $loc->name }}</div>
                                    <div class="text-muted" style="font-size:12px;">{{ $loc->address }}</div>
                                </td>
                                <td class="font-mono" style="font-size:12px;">
                                    @if($loc->is_configured)
                                        {{ number_format($loc->latitude, 6) }}, {{ number_format($loc->longitude, 6) }}
                                    @else
                                        <span class="badge badge-warning">Belum Dikonfigurasi</span>
                                    @endif
                                </td>
                                <td>{{ $loc->geofence_radius_meters }} m / {{ $loc->max_gps_accuracy_meters }} m</td>
                                <td>
                                    <span class="badge {{ $loc->is_active ? 'badge-success' : 'badge-neutral' }}">
                                        {{ $loc->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td>
                                    <a href="{{ route('work-locations.edit', $loc) }}" class="btn btn-secondary btn-sm">Konfigurasi</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="empty-state">Belum ada lokasi kerja.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $locations->links() }}
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Tambah Lokasi Kerja Baru</h2>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('work-locations.store') }}">
                @csrf

                <div class="form-group">
                    <label class="form-label" for="code">Kode Lokasi <span class="required-mark">*</span></label>
                    <input id="code" type="text" name="code" value="{{ old('code') }}" class="form-control" required placeholder="PLANT-01">
                </div>

                <div class="form-group">
                    <label class="form-label" for="name">Nama Lokasi <span class="required-mark">*</span></label>
                    <input id="name" type="text" name="name" value="{{ old('name') }}" class="form-control" required placeholder="Pabrik Utama">
                </div>

                <div class="form-group">
                    <label class="form-label" for="address">Alamat</label>
                    <input id="address" type="text" name="address" value="{{ old('address') }}" class="form-control">
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label" for="latitude">Latitude</label>
                        <input id="latitude" type="number" step="0.0000001" name="latitude" value="{{ old('latitude') }}" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="longitude">Longitude</label>
                        <input id="longitude" type="number" step="0.0000001" name="longitude" value="{{ old('longitude') }}" class="form-control">
                    </div>
                </div>

                <div class="form-group mt-2">
                    <button id="btn-fetch-current-location" type="button" class="btn btn-secondary btn-sm">Ambil Koordinat Browser Saat Ini</button>
                    <div id="gps-helper-status" class="form-help">Hanya bekerja pada localhost atau HTTPS.</div>
                </div>

                <div class="form-grid mt-2">
                    <div class="form-group">
                        <label class="form-label" for="geofence_radius_meters">Radius Geofence (meter) <span class="required-mark">*</span></label>
                        <input id="geofence_radius_meters" type="number" name="geofence_radius_meters" value="{{ old('geofence_radius_meters', 150) }}" class="form-control" required min="20" max="5000">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="max_gps_accuracy_meters">Akurasi GPS Maks (meter) <span class="required-mark">*</span></label>
                        <input id="max_gps_accuracy_meters" type="number" name="max_gps_accuracy_meters" value="{{ old('max_gps_accuracy_meters', 100) }}" class="form-control" required min="10" max="1000">
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">Simpan Lokasi</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
