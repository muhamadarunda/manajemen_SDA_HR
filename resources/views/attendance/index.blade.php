@extends('layouts.app')

@section('title', 'Absensi Wajah & GPS')

@push('scripts')
    @vite(['resources/js/attendance-capture.js'])
@endpush

@section('content')
@php
    $locationReady = $effectiveLocation && $effectiveLocation->isReadyForAttendance();
    $canCheckIn = $hasActiveFace && $todaySchedule && $locationReady && (!$todayAttendance || !$todayAttendance->check_in_at);
    $canCheckOut = $hasActiveFace && $todaySchedule && $locationReady && $todayAttendance && $todayAttendance->check_in_at && !$todayAttendance->check_out_at;
    $canCapture = $canCheckIn || $canCheckOut;
@endphp

<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Status Jadwal &amp; Prasyarat Hari Ini</h2>
            @if($todayAttendance)
                <span class="badge badge-info">{{ App\Models\Attendance::STATUSES[$todayAttendance->status] ?? $todayAttendance->status }}</span>
            @endif
        </div>
        <div class="card-body">
            <table class="data-table mb-4">
                <tr>
                    <th style="width:170px;">Karyawan</th>
                    <td>{{ $employee->full_name }} ({{ $employee->employee_code }})</td>
                </tr>
                <tr>
                    <th>Jadwal Shift</th>
                    <td>
                        @if($todaySchedule)
                            <strong>{{ $todaySchedule->shift?->name }}</strong>
                            ({{ $todaySchedule->starts_at->format('d/m H:i') }} – {{ $todaySchedule->ends_at->format('d/m H:i') }})
                        @else
                            <span class="badge badge-warning">Tidak Ada Jadwal Aktif</span>
                        @endif
                    </td>
                </tr>
                <tr>
                    <th>Lokasi Geofence</th>
                    <td>
                        @if($locationReady)
                            {{ $effectiveLocation->name }} (radius {{ $effectiveLocation->geofence_radius_meters }} m, akurasi maks {{ $effectiveLocation->max_gps_accuracy_meters }} m)
                        @elseif($effectiveLocation)
                            <span class="badge badge-danger">{{ $effectiveLocation->name }} — Koordinat GPS Belum Dikonfigurasi HR</span>
                        @else
                            <span class="badge badge-danger">Lokasi Kerja Belum Ditetapkan</span>
                        @endif
                    </td>
                </tr>
                <tr>
                    <th>Profil Wajah</th>
                    <td>
                        @if($hasActiveFace)
                            <span class="badge badge-success">Aktif</span>
                        @else
                            <span class="badge badge-danger">Belum Aktif</span>
                            <a href="{{ route('face.enrollment') }}" style="margin-left:8px;font-size:12px;">Daftar Wajah Sekarang</a>
                        @endif
                    </td>
                </tr>
                <tr>
                    <th>Check-In Tercatat</th>
                    <td>
                        @if($todayAttendance?->check_in_at)
                            {{ $todayAttendance->check_in_at->format('d M Y H:i:s') }}
                            <span class="text-muted" style="font-size:12px;">(Jarak wajah: {{ number_format($todayAttendance->check_in_face_distance, 4) }}, GPS: {{ round($todayAttendance->check_in_distance_meters) }} m)</span>
                        @else
                            -
                        @endif
                    </td>
                </tr>
                <tr>
                    <th>Check-Out Tercatat</th>
                    <td>
                        @if($todayAttendance?->check_out_at)
                            {{ $todayAttendance->check_out_at->format('d M Y H:i:s') }}
                            <span class="text-muted" style="font-size:12px;">(Durasi kerja: {{ $todayAttendance->work_duration_minutes }} menit)</span>
                        @else
                            -
                        @endif
                    </td>
                </tr>
            </table>

            @if(!$hasActiveFace)
                <div class="alert alert-warning">Anda harus menyelesaikan <a href="{{ route('face.enrollment') }}">Registrasi Wajah</a> sebelum dapat melakukan absensi.</div>
            @elseif(!$todaySchedule)
                <div class="alert alert-warning">Anda tidak memiliki jadwal shift aktif saat ini. Hubungi HR/Supervisor.</div>
            @elseif(!$locationReady)
                <div class="alert alert-warning">Lokasi kerja belum memiliki koordinat GPS yang dikonfigurasi oleh HR.</div>
            @endif
        </div>
    </div>

    <div
        class="card"
        id="attendance-capture-app"
        data-challenge-url="{{ route('attendance.challenge') }}"
        data-check-in-url="{{ route('attendance.check-in') }}"
        data-check-out-url="{{ route('attendance.check-out') }}"
        data-can-capture="{{ $canCapture ? '1' : '0' }}"
    >
        <div class="card-header">
            <h2 class="card-title">Verifikasi Wajah &amp; Lokasi GPS</h2>
        </div>
        <div class="card-body">
            <div class="mb-2">
                <div style="font-size:12px;margin-bottom:4px;" id="att-model-progress-text">Menyiapkan model pengenalan wajah...</div>
                <div class="progress-bar-track">
                    <div id="att-model-progress-fill" class="progress-bar-fill"></div>
                </div>
            </div>

            <div class="camera-stage mt-2">
                <video id="attendance-video" playsinline muted></video>
                <div class="camera-guide-oval"></div>
            </div>

            <div id="attendance-feedback" class="alert alert-info mt-2" style="display:none;"></div>

            <div class="mt-4 flex-gap">
                @if($canCheckIn)
                    <button id="btn-start-checkin" type="button" class="btn btn-primary" disabled>Mulai Check-In</button>
                @endif
                @if($canCheckOut)
                    <button id="btn-start-checkout" type="button" class="btn btn-warning" disabled>Mulai Check-Out</button>
                @endif
                <button id="btn-capture-submit" type="button" class="btn btn-success" disabled>Verifikasi &amp; Kirim</button>
                <button id="btn-cancel-camera" type="button" class="btn btn-secondary" style="display:none;">Tutup Kamera</button>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Riwayat Absensi Saya</h2>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Shift</th>
                        <th>Check-In</th>
                        <th>Check-Out</th>
                        <th>Telat</th>
                        <th>Durasi</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($history as $att)
                        <tr>
                            <td class="font-mono">{{ $att->work_date->format('Y-m-d') }}</td>
                            <td>{{ $att->schedule?->shift?->name ?? '-' }}</td>
                            <td>{{ $att->check_in_at?->format('H:i:s') ?? '-' }}</td>
                            <td>{{ $att->check_out_at?->format('H:i:s') ?? '-' }}</td>
                            <td>{{ $att->late_minutes > 0 ? $att->late_minutes . ' mnt' : '-' }}</td>
                            <td>{{ $att->work_duration_minutes > 0 ? $att->work_duration_minutes . ' mnt' : '-' }}</td>
                            <td>
                                @php
                                    $b = match($att->status) {
                                        'present' => 'badge-success',
                                        'late', 'incomplete' => 'badge-warning',
                                        'absent' => 'badge-danger',
                                        default => 'badge-info',
                                    };
                                @endphp
                                <span class="badge {{ $b }}">{{ App\Models\Attendance::STATUSES[$att->status] ?? $att->status }}</span>
                                @if($att->is_manually_adjusted)
                                    <span class="badge badge-neutral">Koreksi HR</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty-state">Belum ada riwayat absensi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $history->links() }}
    </div>
</div>
@endsection
