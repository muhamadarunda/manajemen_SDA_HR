@extends('layouts.app')

@section('title', 'Slip Gaji Saya')

@section('content')
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Riwayat Slip Gaji — {{ $employee->full_name }}</h2>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Periode</th>
                        <th>Rentang Tanggal</th>
                        <th class="text-right">Gaji Kotor</th>
                        <th class="text-right">Total Potongan</th>
                        <th class="text-right">Gaji Bersih (Net)</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payslips as $rec)
                        <tr>
                            <td style="font-weight:600;">{{ $rec->period?->name }}</td>
                            <td class="font-mono" style="font-size:12px;">{{ $rec->period?->start_date->format('d/m/Y') }} – {{ $rec->period?->end_date->format('d/m/Y') }}</td>
                            <td class="text-right font-mono">Rp {{ number_format($rec->gross_salary, 0, ',', '.') }}</td>
                            <td class="text-right font-mono">Rp {{ number_format($rec->total_deductions, 0, ',', '.') }}</td>
                            <td class="text-right font-mono" style="font-weight:700;">Rp {{ number_format($rec->net_salary, 0, ',', '.') }}</td>
                            <td>
                                <a href="{{ route('payslips.show', $rec) }}" class="btn btn-primary btn-sm">Lihat Slip Gaji</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty-state">Belum ada slip gaji yang dipublikasikan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $payslips->links() }}
    </div>
</div>
@endsection
