@extends('layouts.app')

@section('title', 'Manajemen Lembur')

@section('content')
@if($employee)
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Ajukan Rencana Lembur</h2>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('overtime.store') }}">
            @csrf
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="overtime_date">Tanggal Lembur <span class="required-mark">*</span></label>
                    <input id="overtime_date" type="date" name="overtime_date" value="{{ old('overtime_date', now()->toDateString()) }}" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="planned_start">Jam Mulai Rencana <span class="required-mark">*</span></label>
                    <input id="planned_start" type="time" name="planned_start" value="{{ old('planned_start', '17:00') }}" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="planned_end">Jam Selesai Rencana <span class="required-mark">*</span></label>
                    <input id="planned_end" type="time" name="planned_end" value="{{ old('planned_end', '20:00') }}" class="form-control" required>
                </div>
                <div class="form-group full-width">
                    <label class="form-label" for="reason">Alasan / Pekerjaan Lembur <span class="required-mark">*</span></label>
                    <textarea id="reason" name="reason" rows="2" class="form-control" required>{{ old('reason') }}</textarea>
                </div>
            </div>
            <div class="mt-2">
                <button type="submit" class="btn btn-primary">Kirim Pengajuan Lembur</button>
            </div>
        </form>
    </div>
</div>
@endif

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Daftar Pengajuan &amp; Validasi Lembur</h2>
    </div>
    <div class="card-body">
        @if(auth()->user()->hasRole('hr_manager', 'hr_staff'))
            <form method="GET" action="{{ route('overtime.index') }}" class="filter-bar">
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
                        @foreach(App\Models\OvertimeRequest::STATUSES as $k => $v)
                            <option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="filter-group" style="min-width:auto;">
                    <button type="submit" class="btn btn-primary">Filter</button>
                </div>
            </form>
        @endif

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Karyawan</th>
                        <th>Rencana</th>
                        <th>Aktual (Validasi HR)</th>
                        <th>Alasan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($requests as $ot)
                        <tr>
                            <td class="font-mono">{{ $ot->overtime_date->format('Y-m-d') }}</td>
                            <td>
                                <div style="font-weight:600;">{{ $ot->employee?->full_name }}</div>
                                <div class="text-muted" style="font-size:11px;">{{ $ot->employee?->department?->name }}</div>
                            </td>
                            <td class="font-mono" style="font-size:12px;">
                                {{ $ot->planned_start }}–{{ $ot->planned_end }}
                                <div class="text-muted">{{ $ot->planned_minutes }} mnt</div>
                            </td>
                            <td class="font-mono" style="font-size:12px;">
                                @if($ot->actual_minutes)
                                    {{ $ot->actual_start }}–{{ $ot->actual_end }}
                                    <div class="text-muted">{{ $ot->actual_minutes }} mnt</div>
                                @else
                                    -
                                @endif
                            </td>
                            <td>
                                <div>{{ $ot->reason }}</div>
                                @if($ot->supervisor_comment)
                                    <div class="text-muted" style="font-size:11px;">Sup: {{ $ot->supervisor_comment }}</div>
                                @endif
                                @if($ot->hr_comment)
                                    <div class="text-muted" style="font-size:11px;">HR: {{ $ot->hr_comment }}</div>
                                @endif
                            </td>
                            <td>
                                @php
                                    $b = match($ot->status) {
                                        'validated', 'completed' => 'badge-success',
                                        'pending', 'awaiting_validation', 'approved' => 'badge-warning',
                                        'rejected' => 'badge-danger',
                                        default => 'badge-neutral',
                                    };
                                @endphp
                                <span class="badge {{ $b }}">{{ App\Models\OvertimeRequest::STATUSES[$ot->status] ?? $ot->status }}</span>
                            </td>
                            <td>
                                <div class="table-actions">
                                    @if($ot->status === 'pending' && auth()->user()->can('supervisorAction', $ot))
                                        <form method="POST" action="{{ route('overtime.supervisor.approve', $ot) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-success btn-sm">Setujui</button>
                                        </form>
                                        <form method="POST" action="{{ route('overtime.supervisor.reject', $ot) }}" class="flex-gap">
                                            @csrf
                                            <input type="text" name="supervisor_comment" class="form-control" style="width:120px;padding:3px 6px;font-size:11px;" placeholder="Alasan tolak" required>
                                            <button type="submit" class="btn btn-danger btn-sm">Tolak</button>
                                        </form>
                                    @endif

                                    @if(in_array($ot->status, ['approved', 'awaiting_validation']) && auth()->user()->can('hrValidate', $ot))
                                        <form method="POST" action="{{ route('overtime.hr.validate', $ot) }}" class="flex-gap">
                                            @csrf
                                            <input type="time" name="actual_start" value="{{ $ot->planned_start }}" class="form-control" style="width:95px;padding:3px 6px;font-size:11px;" required>
                                            <input type="time" name="actual_end" value="{{ $ot->planned_end }}" class="form-control" style="width:95px;padding:3px 6px;font-size:11px;" required>
                                            <button type="submit" class="btn btn-primary btn-sm">Validasi Aktual</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty-state">Belum ada data pengajuan lembur.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $requests->links() }}
    </div>
</div>
@endsection
