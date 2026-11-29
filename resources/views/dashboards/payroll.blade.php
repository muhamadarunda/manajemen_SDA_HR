@extends('layouts.app')

@section('title', 'Dashboard Payroll')

@section('content')
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-label">Periode Payroll Terbaru</div>
        <div class="stat-value" style="font-size:17px;">{{ $currentPeriod?->name ?? 'Belum Ada' }}</div>
        <div class="stat-sub">Status: {{ $currentPeriod ? strtoupper($currentPeriod->status) : '-' }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Karyawan Tercakup</div>
        <div class="stat-value">{{ $summary->emp_count ?? 0 }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Total Gaji Kotor (Gross)</div>
        <div class="stat-value" style="font-size:18px;">Rp {{ number_format($summary->total_gross ?? 0, 0, ',', '.') }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Total Potongan</div>
        <div class="stat-value" style="font-size:18px;">Rp {{ number_format($summary->total_deductions ?? 0, 0, ',', '.') }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Total Net Payroll</div>
        <div class="stat-value" style="font-size:18px;color:var(--success);">Rp {{ number_format($summary->total_net ?? 0, 0, ',', '.') }}</div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Riwayat Periode Payroll</h2>
        <a href="{{ route('payroll.periods.index') }}" class="btn btn-primary btn-sm">Kelola Payroll</a>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Periode</th>
                        <th>Rentang</th>
                        <th>Karyawan</th>
                        <th class="text-right">Total Net</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentPeriods as $p)
                        <tr>
                            <td class="font-mono">{{ $p->code }}</td>
                            <td style="font-weight:600;">{{ $p->name }}</td>
                            <td class="font-mono" style="font-size:12px;">{{ $p->start_date->format('d/m/Y') }} – {{ $p->end_date->format('d/m/Y') }}</td>
                            <td>{{ $p->records_count }}</td>
                            <td class="text-right font-mono">Rp {{ number_format($p->records_sum_net_salary ?? 0, 0, ',', '.') }}</td>
                            <td>
                                <span class="badge {{ $p->isPublished() ? 'badge-success' : 'badge-warning' }}">
                                    {{ $p->isPublished() ? 'Published' : 'Draft' }}
                                </span>
                            </td>
                            <td><a href="{{ route('payroll.periods.show', $p) }}" class="btn btn-secondary btn-sm">Buka</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty-state">Belum ada periode payroll.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
