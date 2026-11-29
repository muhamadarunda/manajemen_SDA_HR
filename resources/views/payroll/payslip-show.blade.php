@extends('layouts.app')

@section('title', 'Slip Gaji: ' . $record->period?->name)

@section('content')
<div class="card" style="max-width:820px;margin:0 auto;">
    <div class="card-header">
        <div>
            <h2 class="card-title">SLIP GAJI KARYAWAN — {{ $record->period?->name }}</h2>
            <div class="text-muted" style="font-size:12px;">Periode: {{ $record->period?->start_date->format('d M Y') }} s/d {{ $record->period?->end_date->format('d M Y') }}</div>
        </div>
        <button type="button" class="btn btn-secondary btn-sm no-print" onclick="window.print()">Cetak Slip</button>
    </div>
    <div class="card-body">
        <div class="grid-2 mb-4">
            <table class="data-table">
                <tr><th style="width:140px;">ID Karyawan</th><td class="font-mono">{{ $record->employee_code_snapshot }}</td></tr>
                <tr><th>Nama</th><td>{{ $record->employee_name_snapshot }}</td></tr>
                <tr><th>Departemen</th><td>{{ $record->department_name_snapshot }}</td></tr>
                <tr><th>Jabatan</th><td>{{ $record->position_title_snapshot }}</td></tr>
            </table>
            <table class="data-table">
                <tr><th style="width:140px;">Bank</th><td>{{ $record->bank_name_snapshot ?? '-' }}</td></tr>
                <tr><th>No. Rekening</th><td class="font-mono">{{ $record->bank_account_snapshot ?? '-' }}</td></tr>
                <tr><th>Kehadiran</th><td>Hadir {{ $record->present_days }} hr &bull; Alpa {{ $record->absent_days }} hr</td></tr>
                <tr><th>Lembur Valid</th><td>{{ $record->overtime_minutes }} menit</td></tr>
            </table>
        </div>

        <div class="grid-2">
            <div>
                <h3 style="font-size:13px;font-weight:600;margin:0 0 8px;">PENDAPATAN</h3>
                <table class="data-table">
                    <tr><td>Gaji Pokok</td><td class="text-right font-mono">Rp {{ number_format($record->basic_salary, 0, ',', '.') }}</td></tr>
                    <tr><td>Total Tunjangan</td><td class="text-right font-mono">Rp {{ number_format($record->total_allowances, 0, ',', '.') }}</td></tr>
                    <tr><td>Pembayaran Lembur</td><td class="text-right font-mono">Rp {{ number_format($record->overtime_payment, 0, ',', '.') }}</td></tr>
                    <tr><td>Pendapatan Lain</td><td class="text-right font-mono">Rp {{ number_format($record->other_income, 0, ',', '.') }}</td></tr>
                    <tr style="background:var(--bg-subtle);font-weight:700;">
                        <td>Total Gaji Kotor (Gross)</td>
                        <td class="text-right font-mono">Rp {{ number_format($record->gross_salary, 0, ',', '.') }}</td>
                    </tr>
                </table>
            </div>
            <div>
                <h3 style="font-size:13px;font-weight:600;margin:0 0 8px;">POTONGAN</h3>
                <table class="data-table">
                    <tr><td>Potongan Ketidakhadiran</td><td class="text-right font-mono">Rp {{ number_format($record->absence_deduction, 0, ',', '.') }}</td></tr>
                    <tr><td>Potongan Lain</td><td class="text-right font-mono">Rp {{ number_format($record->other_deduction, 0, ',', '.') }}</td></tr>
                    <tr style="background:var(--bg-subtle);font-weight:700;">
                        <td>Total Potongan</td>
                        <td class="text-right font-mono">Rp {{ number_format($record->total_deductions, 0, ',', '.') }}</td>
                    </tr>
                    <tr style="background:#f0fdf4;font-weight:700;font-size:15px;">
                        <td>GAJI BERSIH (NET)</td>
                        <td class="text-right font-mono" style="color:var(--success);">Rp {{ number_format($record->net_salary, 0, ',', '.') }}</td>
                    </tr>
                </table>
            </div>
        </div>

        @if($record->adjustment_reason)
            <div class="alert alert-info mt-4" style="font-size:12px;">
                <strong>Catatan Penyesuaian:</strong> {{ $record->adjustment_reason }}
            </div>
        @endif

        <div class="mt-4 text-muted" style="font-size:11px;">
            Dokumen ini merupakan hasil simulasi payroll HRIS internal (snapshot historis saat publikasi; pajak dan iuran statutori tidak dihitung otomatis).
        </div>
    </div>
</div>
@endsection
