@extends('layouts.app')

@section('title', 'Laporan HR & Payroll')

@section('content')
<div class="card">
    <div class="card-header">
        <h2 class="card-title">{{ $allowedTypes[$type] ?? 'Laporan' }}</h2>
        <a href="{{ route('reports.export', request()->all() + ['type' => $type]) }}" class="btn btn-success btn-sm">Ekspor CSV</a>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('reports.index') }}" class="filter-bar">
            <div class="filter-group">
                <label for="type">Jenis Laporan</label>
                <select id="type" name="type" class="form-control" onchange="this.form.submit()">
                    @foreach($allowedTypes as $key => $label)
                        <option value="{{ $key }}" @selected($type === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            @if($type !== 'employee' && $type !== 'payroll')
                <div class="filter-group">
                    <label for="date_from">Dari Tanggal</label>
                    <input id="date_from" type="date" name="date_from" value="{{ request('date_from') }}" class="form-control">
                </div>
                <div class="filter-group">
                    <label for="date_to">Sampai Tanggal</label>
                    <input id="date_to" type="date" name="date_to" value="{{ request('date_to') }}" class="form-control">
                </div>
            @endif

            @if($type === 'payroll' && $payrollPeriods->isNotEmpty())
                <div class="filter-group">
                    <label for="payroll_period_id">Periode Payroll</label>
                    <select id="payroll_period_id" name="payroll_period_id" class="form-control">
                        <option value="">Semua Periode</option>
                        @foreach($payrollPeriods as $pp)
                            <option value="{{ $pp->id }}" @selected(request('payroll_period_id') == $pp->id)>{{ $pp->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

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
                <label for="employee_id">Karyawan</label>
                <select id="employee_id" name="employee_id" class="form-control">
                    <option value="">Semua Karyawan</option>
                    @foreach($employees as $emp)
                        <option value="{{ $emp->id }}" @selected(request('employee_id') == $emp->id)>{{ $emp->employee_code }} — {{ $emp->full_name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="filter-group">
                <label for="status">Status</label>
                <input id="status" type="text" name="status" value="{{ request('status') }}" class="form-control" placeholder="Opsional...">
            </div>

            <div class="filter-group" style="min-width:auto;">
                <button type="submit" class="btn btn-primary">Terapkan Filter</button>
            </div>
        </form>

        <div class="table-responsive">
            @if($type === 'employee')
                <table class="data-table">
                    <thead><tr><th>ID</th><th>Nama</th><th>Departemen</th><th>Jabatan</th><th>Tipe</th><th>Status</th><th>Tgl Gabung</th></tr></thead>
                    <tbody>
                        @forelse($records as $r)
                            <tr>
                                <td class="font-mono">{{ $r->employee_code }}</td>
                                <td>{{ $r->full_name }}</td>
                                <td>{{ $r->department?->name }}</td>
                                <td>{{ $r->position?->title }}</td>
                                <td>{{ $r->employment_type }}</td>
                                <td>{{ $r->employment_status }}</td>
                                <td class="font-mono">{{ $r->join_date?->format('Y-m-d') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="empty-state">Tidak ada data.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @elseif(in_array($type, ['attendance', 'late', 'absence']))
                <table class="data-table">
                    <thead><tr><th>Tanggal</th><th>Karyawan</th><th>Departemen</th><th>Shift</th><th>Check-In</th><th>Check-Out</th><th>Telat</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse($records as $r)
                            <tr>
                                <td class="font-mono">{{ $r->work_date?->format('Y-m-d') }}</td>
                                <td>{{ $r->employee?->employee_code }} — {{ $r->employee?->full_name }}</td>
                                <td>{{ $r->employee?->department?->name }}</td>
                                <td>{{ $r->schedule?->shift?->code ?? '-' }}</td>
                                <td class="font-mono">{{ $r->check_in_at?->format('H:i:s') ?? '-' }}</td>
                                <td class="font-mono">{{ $r->check_out_at?->format('H:i:s') ?? '-' }}</td>
                                <td>{{ $r->late_minutes }} mnt</td>
                                <td>{{ $r->status }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="empty-state">Tidak ada data.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @elseif($type === 'leave')
                <table class="data-table">
                    <thead><tr><th>Karyawan</th><th>Departemen</th><th>Jenis</th><th>Mulai</th><th>Selesai</th><th>Hari</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse($records as $r)
                            <tr>
                                <td>{{ $r->employee?->employee_code }} — {{ $r->employee?->full_name }}</td>
                                <td>{{ $r->employee?->department?->name }}</td>
                                <td>{{ $r->leaveType?->name }}</td>
                                <td class="font-mono">{{ $r->start_date?->format('Y-m-d') }}</td>
                                <td class="font-mono">{{ $r->end_date?->format('Y-m-d') }}</td>
                                <td>{{ $r->total_days }}</td>
                                <td>{{ $r->status }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="empty-state">Tidak ada data.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @elseif($type === 'overtime')
                <table class="data-table">
                    <thead><tr><th>Tanggal</th><th>Karyawan</th><th>Departemen</th><th>Rencana (mnt)</th><th>Aktual (mnt)</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse($records as $r)
                            <tr>
                                <td class="font-mono">{{ $r->overtime_date?->format('Y-m-d') }}</td>
                                <td>{{ $r->employee?->employee_code }} — {{ $r->employee?->full_name }}</td>
                                <td>{{ $r->employee?->department?->name }}</td>
                                <td>{{ $r->planned_minutes }}</td>
                                <td>{{ $r->actual_minutes ?? '-' }}</td>
                                <td>{{ $r->status }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="empty-state">Tidak ada data.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @elseif($type === 'payroll')
                <table class="data-table">
                    <thead><tr><th>Periode</th><th>Karyawan</th><th>Departemen</th><th class="text-right">Gross</th><th class="text-right">Potongan</th><th class="text-right">Net</th></tr></thead>
                    <tbody>
                        @forelse($records as $r)
                            <tr>
                                <td>{{ $r->period?->code }} ({{ $r->period?->status }})</td>
                                <td>{{ $r->employee_code_snapshot }} — {{ $r->employee_name_snapshot }}</td>
                                <td>{{ $r->department_name_snapshot }}</td>
                                <td class="text-right font-mono">{{ number_format($r->gross_salary, 0, ',', '.') }}</td>
                                <td class="text-right font-mono">{{ number_format($r->total_deductions, 0, ',', '.') }}</td>
                                <td class="text-right font-mono" style="font-weight:700;">{{ number_format($r->net_salary, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="empty-state">Tidak ada data.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @endif
        </div>
        {{ $records->links() }}
    </div>
</div>
@endsection
