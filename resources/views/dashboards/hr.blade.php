@extends('layouts.app')

@section('title', 'Dashboard Operasional HR')

@section('content')
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-label">Total Karyawan</div>
        <div class="stat-value">{{ $totalEmployees }}</div>
        <div class="stat-sub">Aktif: {{ $activeEmployees }} &bull; Baru bulan ini: {{ $newEmployees }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Hadir Hari Ini</div>
        <div class="stat-value" style="color:var(--success);">{{ $presentToday }}</div>
        <div class="stat-sub">Terlambat: {{ $lateToday }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Alpa / Cuti Hari Ini</div>
        <div class="stat-value">{{ $absentToday }} / {{ $employeesOnLeave }}</div>
        <div class="stat-sub">Alpa: {{ $absentToday }} &bull; Sedang Cuti: {{ $employeesOnLeave }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Menunggu Persetujuan</div>
        <div class="stat-value" style="color:var(--warning);">{{ $pendingLeaves + $pendingOvertimes }}</div>
        <div class="stat-sub">Cuti: {{ $pendingLeaves }} &bull; Lembur: {{ $pendingOvertimes }}</div>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Distribusi Karyawan Aktif per Departemen</h2>
            <a href="{{ route('employees.index') }}" class="btn btn-secondary btn-sm">Lihat Semua</a>
        </div>
        <div class="card-body">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Departemen</th>
                        <th class="text-right">Jumlah Karyawan Aktif</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($departmentDistribution as $dept)
                        <tr>
                            <td class="font-mono">{{ $dept->code }}</td>
                            <td>{{ $dept->name }}</td>
                            <td class="text-right font-mono" style="font-weight:600;">{{ $dept->employees_count }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Ringkasan Absensi Hari Ini ({{ now()->format('d M Y') }})</h2>
            <a href="{{ route('attendance.monitor') }}" class="btn btn-secondary btn-sm">Monitoring</a>
        </div>
        <div class="card-body">
            <table class="data-table mb-4">
                <thead>
                    <tr>
                        <th>Status</th>
                        <th class="text-right">Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach(App\Models\Attendance::STATUSES as $k => $label)
                        @if(($todayAttCounts[$k] ?? 0) > 0)
                            <tr>
                                <td>{{ $label }}</td>
                                <td class="text-right font-mono">{{ $todayAttCounts[$k] }}</td>
                            </tr>
                        @endif
                    @endforeach
                    @if($todayAttCounts->isEmpty())
                        <tr><td colspan="2" class="empty-state">Belum ada transaksi absensi hari ini.</td></tr>
                    @endif
                </tbody>
            </table>

            @if($recentAttendances->isNotEmpty())
                <h3 style="font-size:12px;font-weight:600;color:var(--text-secondary);margin:0 0 8px;">CHECK-IN TERBARU HARI INI</h3>
                <table class="data-table">
                    <tbody>
                        @foreach($recentAttendances as $att)
                            <tr>
                                <td>{{ $att->employee?->full_name }}</td>
                                <td class="font-mono">{{ $att->check_in_at?->format('H:i:s') }}</td>
                                <td><span class="badge {{ $att->status === 'present' ? 'badge-success' : 'badge-warning' }}">{{ $att->status }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>
</div>
@endsection
