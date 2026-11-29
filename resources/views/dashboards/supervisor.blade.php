@extends('layouts.app')

@section('title', 'Dashboard Supervisor')

@section('content')
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-label">Ukuran Tim Langsung</div>
        <div class="stat-value">{{ $teamSize }}</div>
        <div class="stat-sub">Karyawan aktif di bawah supervisi</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Tim Hadir Hari Ini</div>
        <div class="stat-value" style="color:var(--success);">{{ $presentToday }}</div>
        <div class="stat-sub">Terlambat: {{ $lateToday }} &bull; Alpa: {{ $absentToday }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Cuti Menunggu Persetujuan</div>
        <div class="stat-value" style="color:var(--warning);">{{ $leavesAwaitingApproval }}</div>
        <div class="stat-sub"><a href="{{ route('leave.index') }}">Tinjau pengajuan cuti</a></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Lembur Menunggu Persetujuan</div>
        <div class="stat-value" style="color:var(--warning);">{{ $overtimesAwaitingApproval }}</div>
        <div class="stat-sub"><a href="{{ route('overtime.index') }}">Tinjau pengajuan lembur</a></div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Ringkasan Absensi Tim Hari Ini ({{ now()->format('d M Y') }})</h2>
        <a href="{{ route('attendance.monitor') }}" class="btn btn-secondary btn-sm">Monitoring Lengkap</a>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Karyawan</th>
                        <th>Jabatan</th>
                        <th>Shift</th>
                        <th>Check-In</th>
                        <th>Check-Out</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($teamAttendances as $att)
                        <tr>
                            <td>
                                <div style="font-weight:600;">{{ $att->employee?->full_name }}</div>
                                <div class="text-muted font-mono" style="font-size:11px;">{{ $att->employee?->employee_code }}</div>
                            </td>
                            <td>{{ $att->employee?->position?->title }}</td>
                            <td>{{ $att->schedule?->shift?->name ?? '-' }}</td>
                            <td class="font-mono">{{ $att->check_in_at?->format('H:i:s') ?? '-' }}</td>
                            <td class="font-mono">{{ $att->check_out_at?->format('H:i:s') ?? '-' }}</td>
                            <td><span class="badge {{ $att->status === 'present' ? 'badge-success' : 'badge-warning' }}">{{ App\Models\Attendance::STATUSES[$att->status] ?? $att->status }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty-state">Belum ada catatan absensi tim hari ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
