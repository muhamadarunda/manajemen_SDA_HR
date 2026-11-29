@extends('layouts.app')

@section('title', 'Periode Payroll')

@section('content')
<div class="alert alert-info">
    <strong>Catatan Simulasi Payroll:</strong> Modul ini adalah simulasi penggajian untuk demonstrasi HRIS manufaktur (Gaji Pokok + Tunjangan + Lembur Tervalidasi HR + Pendapatan Lain &minus; Potongan Alpa &minus; Potongan Lain). Perhitungan pajak PPh21 / BPJS resmi dikecualikan secara eksplisit.
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Daftar Periode Payroll</h2>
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
                        @forelse($periods as $p)
                            <tr>
                                <td class="font-mono">{{ $p->code }}</td>
                                <td style="font-weight:600;">{{ $p->name }}</td>
                                <td class="font-mono" style="font-size:11px;">{{ $p->start_date->format('d/m/Y') }} – {{ $p->end_date->format('d/m/Y') }}</td>
                                <td>{{ $p->records_count }}</td>
                                <td class="text-right font-mono">Rp {{ number_format($p->records_sum_net_salary ?? 0, 0, ',', '.') }}</td>
                                <td>
                                    <span class="badge {{ $p->isPublished() ? 'badge-success' : 'badge-warning' }}">
                                        {{ $p->isPublished() ? 'Published (Locked)' : 'Draft' }}
                                    </span>
                                </td>
                                <td>
                                    <a href="{{ route('payroll.periods.show', $p) }}" class="btn btn-secondary btn-sm">Kelola</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="empty-state">Belum ada periode payroll.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $periods->links() }}
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Buat Periode Payroll Baru</h2>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('payroll.periods.store') }}">
                @csrf
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label" for="code">Kode Periode <span class="required-mark">*</span></label>
                        <input id="code" type="text" name="code" class="form-control" required placeholder="PAY-2026-11">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="name">Nama Periode <span class="required-mark">*</span></label>
                        <input id="name" type="text" name="name" class="form-control" required placeholder="Payroll November 2026">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="start_date">Tanggal Mulai <span class="required-mark">*</span></label>
                        <input id="start_date" type="date" name="start_date" value="{{ now()->startOfMonth()->toDateString() }}" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="end_date">Tanggal Selesai <span class="required-mark">*</span></label>
                        <input id="end_date" type="date" name="end_date" value="{{ now()->endOfMonth()->toDateString() }}" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="pay_date">Tanggal Pembayaran</label>
                        <input id="pay_date" type="date" name="pay_date" value="{{ now()->endOfMonth()->toDateString() }}" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="overtime_hourly_rate">Tarif Lembur/Jam (Rp) <span class="required-mark">*</span></label>
                        <input id="overtime_hourly_rate" type="number" name="overtime_hourly_rate" value="{{ $defaultOvertimeRate }}" min="0" step="500" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="absence_daily_deduction">Potongan Alpa/Hari (Rp) <span class="required-mark">*</span></label>
                        <input id="absence_daily_deduction" type="number" name="absence_daily_deduction" value="{{ $defaultAbsenceDeduction }}" min="0" step="5000" class="form-control" required>
                    </div>
                    <div class="form-group full-width">
                        <label class="form-label" for="notes">Catatan</label>
                        <textarea id="notes" name="notes" rows="2" class="form-control"></textarea>
                    </div>
                </div>
                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">Buat Periode Payroll</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
