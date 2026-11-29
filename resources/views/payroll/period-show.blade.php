@extends('layouts.app')

@section('title', 'Detail Payroll: ' . $period->name)

@section('breadcrumbs')
    <a href="{{ route('payroll.periods.index') }}">Periode Payroll</a> / <span>{{ $period->code }}</span>
@endsection

@section('content')
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-label">Status Periode</div>
        <div class="stat-value" style="font-size:18px;">
            <span class="badge {{ $period->isPublished() ? 'badge-success' : 'badge-warning' }}">
                {{ $period->isPublished() ? 'Published (Terkunci)' : 'Draft' }}
            </span>
        </div>
        <div class="stat-sub">{{ $period->start_date->format('d M Y') }} – {{ $period->end_date->format('d M Y') }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Jumlah Karyawan</div>
        <div class="stat-value">{{ $totals->emp_count ?? 0 }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Total Gaji Kotor (Gross)</div>
        <div class="stat-value" style="font-size:18px;">Rp {{ number_format($totals->total_gross ?? 0, 0, ',', '.') }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Total Potongan</div>
        <div class="stat-value" style="font-size:18px;">Rp {{ number_format($totals->total_deductions ?? 0, 0, ',', '.') }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Total Gaji Bersih (Net)</div>
        <div class="stat-value" style="font-size:18px;color:var(--success);">Rp {{ number_format($totals->total_net ?? 0, 0, ',', '.') }}</div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Daftar Slip Gaji — {{ $period->name }}</h2>
        <div class="flex-gap">
            @if(!$period->isPublished())
                <form method="POST" action="{{ route('payroll.periods.generate', $period) }}" data-confirm="Generate / hitung ulang draft payroll untuk periode ini?">
                    @csrf
                    <button type="submit" class="btn btn-primary btn-sm">Generate / Hitung Ulang Draft</button>
                </form>
                @if(($totals->emp_count ?? 0) > 0)
                    <form method="POST" action="{{ route('payroll.periods.publish', $period) }}" data-confirm="Publikasikan payroll ini? Setelah dipublikasikan, angka akan terkunci permanen dan karyawan dapat melihat slip gaji.">
                        @csrf
                        <button type="submit" class="btn btn-success btn-sm">Publikasikan Payroll</button>
                    </form>
                @endif
            @endif
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Karyawan (Snapshot)</th>
                        <th>Hadir / Alpa / Lembur</th>
                        <th class="text-right">Gaji Pokok</th>
                        <th class="text-right">Tunjangan</th>
                        <th class="text-right">Lembur</th>
                        <th class="text-right">Gross</th>
                        <th class="text-right">Potongan</th>
                        <th class="text-right">Net Salary</th>
                        <th>Aksi / Penyesuaian</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($records as $rec)
                        <tr>
                            <td>
                                <div style="font-weight:600;">{{ $rec->employee_name_snapshot }}</div>
                                <div class="text-muted" style="font-size:11px;">{{ $rec->employee_code_snapshot }} &bull; {{ $rec->department_name_snapshot }}</div>
                            </td>
                            <td style="font-size:12px;">
                                H: {{ $rec->present_days }} | A: {{ $rec->absent_days }} | OT: {{ $rec->overtime_minutes }}m
                            </td>
                            <td class="text-right font-mono">{{ number_format($rec->basic_salary, 0, ',', '.') }}</td>
                            <td class="text-right font-mono">{{ number_format($rec->total_allowances, 0, ',', '.') }}</td>
                            <td class="text-right font-mono">{{ number_format($rec->overtime_payment, 0, ',', '.') }}</td>
                            <td class="text-right font-mono">{{ number_format($rec->gross_salary, 0, ',', '.') }}</td>
                            <td class="text-right font-mono">{{ number_format($rec->total_deductions, 0, ',', '.') }}</td>
                            <td class="text-right font-mono" style="font-weight:700;">{{ number_format($rec->net_salary, 0, ',', '.') }}</td>
                            <td>
                                <div class="table-actions">
                                    <a href="{{ route('payslips.show', $rec) }}" class="btn btn-secondary btn-sm">Slip</a>
                                    @if(!$period->isPublished())
                                        <form method="POST" action="{{ route('payroll.records.adjust', $rec) }}" class="flex-gap">
                                            @csrf
                                            @method('PUT')
                                            <input type="number" name="other_income" value="{{ (int) $rec->other_income }}" class="form-control" style="width:85px;padding:3px 6px;font-size:11px;" title="Pendapatan Lain">
                                            <input type="number" name="other_deduction" value="{{ (int) $rec->other_deduction }}" class="form-control" style="width:85px;padding:3px 6px;font-size:11px;" title="Potongan Lain">
                                            <input type="text" name="adjustment_reason" value="{{ $rec->adjustment_reason }}" class="form-control" style="width:120px;padding:3px 6px;font-size:11px;" placeholder="Alasan penyesuaian" required>
                                            <button type="submit" class="btn btn-primary btn-sm">Sesuaikan</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="empty-state">Belum ada data payroll. Klik "Generate Draft" di atas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $records->links() }}
    </div>
</div>
@endsection
