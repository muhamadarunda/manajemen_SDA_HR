@extends('layouts.app')

@section('title', 'Manajemen Cuti & Izin')

@section('content')
@if($employee && $balances->isNotEmpty())
<div class="stats-grid">
    @foreach($balances as $bal)
        <div class="stat-card">
            <div class="stat-label">Saldo {{ $bal->leaveType?->name }} ({{ $bal->year }})</div>
            <div class="stat-value">{{ number_format($bal->remaining_days, 1) }} <span style="font-size:13px;font-weight:400;">hari</span></div>
            <div class="stat-sub">Terpakai {{ number_format($bal->used_days, 1) }} dari {{ number_format($bal->allocated_days, 1) }} hari</div>
        </div>
    @endforeach
</div>
@endif

@if($employee)
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Ajukan Cuti / Izin Baru</h2>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('leave.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="leave_type_id">Jenis Cuti <span class="required-mark">*</span></label>
                    <select id="leave_type_id" name="leave_type_id" class="form-control" required>
                        @foreach($leaveTypes as $lt)
                            <option value="{{ $lt->id }}">{{ $lt->name }} {{ $lt->requires_document ? '(Wajib Lampiran)' : '' }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="document">Dokumen Pendukung (PDF/JPG/PNG)</label>
                    <input id="document" type="file" name="document" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                </div>
                <div class="form-group">
                    <label class="form-label" for="start_date">Tanggal Mulai <span class="required-mark">*</span></label>
                    <input id="start_date" type="date" name="start_date" value="{{ old('start_date', now()->toDateString()) }}" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="end_date">Tanggal Selesai <span class="required-mark">*</span></label>
                    <input id="end_date" type="date" name="end_date" value="{{ old('end_date', now()->toDateString()) }}" class="form-control" required>
                </div>
                <div class="form-group full-width">
                    <label class="form-label" for="reason">Alasan Pengajuan <span class="required-mark">*</span></label>
                    <textarea id="reason" name="reason" rows="2" class="form-control" required>{{ old('reason') }}</textarea>
                </div>
            </div>
            <div class="mt-2">
                <button type="submit" class="btn btn-primary">Kirim Pengajuan Cuti</button>
            </div>
        </form>
    </div>
</div>
@endif

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Daftar Pengajuan Cuti &amp; Persetujuan</h2>
    </div>
    <div class="card-body">
        @if(auth()->user()->hasRole('hr_manager', 'hr_staff', 'supervisor'))
            <form method="GET" action="{{ route('leave.index') }}" class="filter-bar">
                @if(auth()->user()->hasRole('hr_manager', 'hr_staff'))
                    <div class="filter-group">
                        <label for="department_id">Departemen</label>
                        <select id="department_id" name="department_id" class="form-control">
                            <option value="">Semua Departemen</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}" @selected(request('department_id') == $dept->id)>{{ $dept->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="filter-group">
                    <label for="status">Status</label>
                    <select id="status" name="status" class="form-control">
                        <option value="">Semua Status</option>
                        @foreach(App\Models\LeaveRequest::STATUSES as $k => $v)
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
                        <th>Karyawan</th>
                        <th>Jenis</th>
                        <th>Rentang Tanggal</th>
                        <th>Hari</th>
                        <th>Alasan &amp; Dokumen</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($requests as $lr)
                        <tr>
                            <td>
                                <div style="font-weight:600;">{{ $lr->employee?->full_name }}</div>
                                <div class="text-muted" style="font-size:11px;">{{ $lr->employee?->department?->name }}</div>
                            </td>
                            <td>{{ $lr->leaveType?->name }}</td>
                            <td class="font-mono" style="font-size:12px;">{{ $lr->start_date->format('d/m/Y') }} – {{ $lr->end_date->format('d/m/Y') }}</td>
                            <td>{{ $lr->total_days }}</td>
                            <td>
                                <div>{{ $lr->reason }}</div>
                                @if($lr->document_path)
                                    <a href="{{ route('leave.document', $lr) }}" target="_blank" style="font-size:11px;">Lihat Lampiran</a>
                                @endif
                                @if($lr->rejection_reason)
                                    <div style="font-size:11px;color:var(--danger);">Alasan tolak: {{ $lr->rejection_reason }}</div>
                                @endif
                            </td>
                            <td>
                                @php
                                    $b = match($lr->status) {
                                        'approved' => 'badge-success',
                                        'pending_supervisor', 'pending_hr' => 'badge-warning',
                                        'rejected' => 'badge-danger',
                                        default => 'badge-neutral',
                                    };
                                @endphp
                                <span class="badge {{ $b }}">{{ App\Models\LeaveRequest::STATUSES[$lr->status] ?? $lr->status }}</span>
                            </td>
                            <td>
                                <div class="table-actions">
                                    @if($lr->status === 'pending_supervisor' && auth()->user()->can('supervisorAction', $lr))
                                        <form method="POST" action="{{ route('leave.supervisor.approve', $lr) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-success btn-sm">Setujui (Sup)</button>
                                        </form>
                                        <form method="POST" action="{{ route('leave.supervisor.reject', $lr) }}" class="flex-gap">
                                            @csrf
                                            <input type="text" name="rejection_reason" class="form-control" style="width:120px;padding:3px 6px;font-size:11px;" placeholder="Alasan tolak" required>
                                            <button type="submit" class="btn btn-danger btn-sm">Tolak</button>
                                        </form>
                                    @endif

                                    @if($lr->status === 'pending_hr' && auth()->user()->can('hrAction', $lr))
                                        <form method="POST" action="{{ route('leave.hr.approve', $lr) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-success btn-sm">Validasi HR</button>
                                        </form>
                                        <form method="POST" action="{{ route('leave.hr.reject', $lr) }}" class="flex-gap">
                                            @csrf
                                            <input type="text" name="rejection_reason" class="form-control" style="width:120px;padding:3px 6px;font-size:11px;" placeholder="Alasan tolak" required>
                                            <button type="submit" class="btn btn-danger btn-sm">Tolak</button>
                                        </form>
                                    @endif

                                    @if(!in_array($lr->status, ['rejected', 'cancelled']) && auth()->user()->can('cancel', $lr))
                                        <form method="POST" action="{{ route('leave.cancel', $lr) }}" class="flex-gap" data-confirm="Batalkan pengajuan cuti ini?">
                                            @csrf
                                            <input type="hidden" name="cancellation_reason" value="Dibatalkan melalui portal HRIS">
                                            <button type="submit" class="btn btn-secondary btn-sm">Batalkan</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty-state">Belum ada pengajuan cuti.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $requests->links() }}
    </div>
</div>
@endsection
