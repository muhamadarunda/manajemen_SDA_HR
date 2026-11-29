@extends('layouts.app')

@section('title', 'Dashboard Karyawan')

@section('content')
@if(!$employee)
    <div class="alert alert-warning">Akun Anda belum terhubung ke profil karyawan. Hubungi HR Staff untuk menautkan data karyawan.</div>
@else
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-label">Profil Karyawan</div>
            <div class="stat-value" style="font-size:16px;">{{ $employee->full_name }}</div>
            <div class="stat-sub">{{ $employee->employee_code }} &bull; {{ $employee->department?->name }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Shift Hari Ini</div>
            <div class="stat-value" style="font-size:16px;">{{ $todaySchedule?->shift?->name ?? 'Tidak Terjadwal' }}</div>
            <div class="stat-sub">
                {{ $todaySchedule ? $todaySchedule->starts_at->format('H:i').' – '.$todaySchedule->ends_at->format('H:i') : 'Hubungi HR/Supervisor' }}
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Status Absensi Hari Ini</div>
            <div class="stat-value" style="font-size:16px;">
                {{ $todayAttendance ? (App\Models\Attendance::STATUSES[$todayAttendance->status] ?? $todayAttendance->status) : 'Belum Absen' }}
            </div>
            <div class="stat-sub">
                In: {{ $todayAttendance?->check_in_at?->format('H:i') ?? '-' }} &bull; Out: {{ $todayAttendance?->check_out_at?->format('H:i') ?? '-' }}
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Saldo Cuti Tahunan</div>
            @php $annualBal = $leaveBalances->first(fn ($b) => $b->leaveType?->code === 'ANNUAL'); @endphp
            <div class="stat-value">{{ $annualBal ? number_format($annualBal->remaining_days, 1) : '0' }} <span style="font-size:13px;font-weight:400;">hari</span></div>
            <div class="stat-sub">Wajah: {{ $employee->faceProfile?->status === 'active' ? 'Aktif' : 'Belum Terdaftar' }}</div>
        </div>
    </div>

    <div class="grid-2">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Aksi Cepat Kehadiran</h2>
                <a href="{{ route('attendance.index') }}" class="btn btn-primary btn-sm">Buka Absensi</a>
            </div>
            <div class="card-body">
                <p style="margin-top:0;color:var(--text-secondary);">Pastikan profil wajah sudah terdaftar dan Anda berada dalam radius lokasi kerja sebelum melakukan check-in/check-out.</p>
                <div class="flex-gap">
                    <a href="{{ route('face.enrollment') }}" class="btn btn-secondary btn-sm">Registrasi Wajah</a>
                    <a href="{{ route('schedules.my') }}" class="btn btn-secondary btn-sm">Jadwal Kerja Saya</a>
                    <a href="{{ route('leave.index') }}" class="btn btn-secondary btn-sm">Ajukan Cuti</a>
                    <a href="{{ route('overtime.index') }}" class="btn btn-secondary btn-sm">Ajukan Lembur</a>
                </div>
                @if($latestPayslip)
                    <div class="mt-4" style="padding:12px;background:var(--bg-subtle);border:1px solid var(--border-color);border-radius:6px;">
                        <div style="font-size:12px;color:var(--text-muted);">SLIP GAJI TERBARU</div>
                        <div class="flex-between mt-2">
                            <div>
                                <strong>{{ $latestPayslip->period?->name }}</strong>
                                <div class="font-mono" style="font-size:13px;">Net: Rp {{ number_format($latestPayslip->net_salary, 0, ',', '.') }}</div>
                            </div>
                            <a href="{{ route('payslips.show', $latestPayslip) }}" class="btn btn-secondary btn-sm">Lihat Slip</a>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Notifikasi Terbaru</h2>
                <a href="{{ route('notifications.index') }}" class="btn btn-secondary btn-sm">Semua</a>
            </div>
            <div class="card-body">
                @forelse($recentNotifications as $notif)
                    <div style="padding:8px 0;border-bottom:1px solid var(--border-color);">
                        <div style="font-weight:600;font-size:13px;">
                            @if(!$notif->is_read)<span class="badge badge-info">Baru</span>@endif
                            {{ $notif->title }}
                        </div>
                        <div style="font-size:12px;color:var(--text-secondary);">{{ $notif->message }}</div>
                        <div style="font-size:11px;color:var(--text-muted);">{{ $notif->created_at?->diffForHumans() }}</div>
                    </div>
                @empty
                    <div class="empty-state">Tidak ada notifikasi.</div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="grid-2">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Riwayat Cuti Terbaru</h2>
            </div>
            <div class="card-body">
                <table class="data-table">
                    <thead><tr><th>Jenis</th><th>Tanggal</th><th>Hari</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse($recentLeaves as $lr)
                            <tr>
                                <td>{{ $lr->leaveType?->name }}</td>
                                <td class="font-mono" style="font-size:12px;">{{ $lr->start_date->format('d/m') }}–{{ $lr->end_date->format('d/m/Y') }}</td>
                                <td>{{ $lr->total_days }}</td>
                                <td><span class="badge badge-neutral">{{ App\Models\LeaveRequest::STATUSES[$lr->status] ?? $lr->status }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="empty-state">Belum ada pengajuan cuti.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Riwayat Lembur Terbaru</h2>
            </div>
            <div class="card-body">
                <table class="data-table">
                    <thead><tr><th>Tanggal</th><th>Rencana</th><th>Aktual</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse($recentOvertimes as $ot)
                            <tr>
                                <td class="font-mono">{{ $ot->overtime_date->format('d/m/Y') }}</td>
                                <td>{{ $ot->planned_minutes }} mnt</td>
                                <td>{{ $ot->actual_minutes ? $ot->actual_minutes.' mnt' : '-' }}</td>
                                <td><span class="badge badge-neutral">{{ App\Models\OvertimeRequest::STATUSES[$ot->status] ?? $ot->status }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="empty-state">Belum ada pengajuan lembur.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endif
@endsection
