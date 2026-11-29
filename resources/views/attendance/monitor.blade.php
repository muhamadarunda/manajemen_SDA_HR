@extends('layouts.app')

@section('title', 'Monitoring & Koreksi Absensi')

@section('content')
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Monitoring Absensi Karyawan</h2>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('attendance.monitor') }}" class="filter-bar">
            <div class="filter-group">
                <label for="date">Tanggal</label>
                <input id="date" type="date" name="date" value="{{ request('date') }}" class="form-control">
            </div>
            <div class="filter-group">
                <label for="department_id">Departemen</label>
                <select id="department_id" name="department_id" class="form-control">
                    <option value="">Semua Departemen</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept->id }}" @selected(request('department_id') == $dept->id)>{{ $dept->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="filter-group">
                <label for="status">Status</label>
                <select id="status" name="status" class="form-control">
                    <option value="">Semua Status</option>
                    @foreach(App\Models\Attendance::STATUSES as $key => $label)
                        <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="filter-group" style="flex:1;min-width:180px;">
                <label for="search">Cari Karyawan</label>
                <input id="search" type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="ID atau Nama...">
            </div>
            <div class="filter-group" style="min-width:auto;">
                <button type="submit" class="btn btn-primary">Filter</button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Karyawan</th>
                        <th>Shift</th>
                        <th>Check-In (Wajah / GPS)</th>
                        <th>Check-Out</th>
                        <th>Telat / Durasi</th>
                        <th>Status</th>
                        @if($canCorrect)<th>Aksi</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($attendances as $att)
                        <tr>
                            <td class="font-mono">{{ $att->work_date->format('Y-m-d') }}</td>
                            <td>
                                <div style="font-weight:600;">{{ $att->employee?->full_name }}</div>
                                <div class="text-muted" style="font-size:11px;">{{ $att->employee?->employee_code }} &bull; {{ $att->employee?->department?->name }}</div>
                            </td>
                            <td>{{ $att->schedule?->shift?->code ?? '-' }}</td>
                            <td>
                                @if($att->check_in_at)
                                    <div class="font-mono">{{ $att->check_in_at->format('H:i:s') }}</div>
                                    <div class="text-muted" style="font-size:11px;">
                                        Face: {{ $att->check_in_face_verified ? number_format($att->check_in_face_distance, 3) : '-' }} |
                                        GPS: {{ $att->check_in_gps_verified ? round($att->check_in_distance_meters).'m' : '-' }}
                                    </div>
                                @else
                                    -
                                @endif
                            </td>
                            <td>{{ $att->check_out_at?->format('d/m H:i:s') ?? '-' }}</td>
                            <td>
                                {{ $att->late_minutes > 0 ? $att->late_minutes.'m telat' : 'Tepat waktu' }}
                                <div class="text-muted" style="font-size:11px;">{{ $att->work_duration_minutes }} mnt kerja</div>
                            </td>
                            <td>
                                <span class="badge {{ $att->status === 'present' ? 'badge-success' : ($att->status === 'absent' ? 'badge-danger' : 'badge-warning') }}">
                                    {{ App\Models\Attendance::STATUSES[$att->status] ?? $att->status }}
                                </span>
                                @if($att->is_manually_adjusted)
                                    <span class="badge badge-neutral">Dikoreksi</span>
                                @endif
                            </td>
                            @if($canCorrect)
                                <td>
                                    <a href="{{ route('attendance.correct', $att) }}" class="btn btn-secondary btn-sm">Koreksi</a>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="8" class="empty-state">Tidak ada catatan absensi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $attendances->links() }}
    </div>
</div>
@endsection
