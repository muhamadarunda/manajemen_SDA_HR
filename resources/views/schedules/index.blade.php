@extends('layouts.app')

@section('title', 'Kalender & Penugasan Shift')

@section('content')
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Kalender Jadwal Shift ({{ $weekStart->format('d M Y') }} – {{ $weekEnd->format('d M Y') }})</h2>
        <div class="flex-gap">
            <a href="{{ route('schedules.index', ['week_start' => $weekStart->copy()->subWeek()->toDateString(), 'department_id' => request('department_id')]) }}" class="btn btn-secondary btn-sm">&laquo; Minggu Lalu</a>
            <a href="{{ route('schedules.index', ['week_start' => now()->startOfWeek()->toDateString(), 'department_id' => request('department_id')]) }}" class="btn btn-secondary btn-sm">Minggu Ini</a>
            <a href="{{ route('schedules.index', ['week_start' => $weekStart->copy()->addWeek()->toDateString(), 'department_id' => request('department_id')]) }}" class="btn btn-secondary btn-sm">Minggu Depan &raquo;</a>
        </div>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('schedules.index') }}" class="filter-bar">
            <div class="filter-group">
                <label for="week_start">Mulai Minggu</label>
                <input id="week_start" type="date" name="week_start" value="{{ $weekStart->toDateString() }}" class="form-control">
            </div>
            <div class="filter-group">
                <label for="department_id">Filter Departemen</label>
                <select id="department_id" name="department_id" class="form-control">
                    <option value="">Semua Departemen</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept->id }}" @selected(request('department_id') == $dept->id)>{{ $dept->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="filter-group" style="min-width:auto;">
                <button type="submit" class="btn btn-primary">Tampilkan</button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Karyawan</th>
                        @foreach($dates as $date)
                            <th>
                                <div>{{ $date->format('D') }}</div>
                                <div class="text-muted" style="font-size:11px;font-weight:400;">{{ $date->format('d/m') }}</div>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse($employees as $emp)
                        @php $empScheds = $schedules->get($emp->id, collect()); @endphp
                        <tr>
                            <td>
                                <div style="font-weight:600;">{{ $emp->full_name }}</div>
                                <div class="text-muted" style="font-size:11px;">{{ $emp->employee_code }} &bull; {{ $emp->department?->name }}</div>
                            </td>
                            @foreach($dates as $date)
                                @php $sched = $empScheds->get($date->toDateString()); @endphp
                                <td>
                                    @if($sched)
                                        <div style="font-size:12px;font-weight:600;">{{ $sched->shift?->code }}</div>
                                        <div class="text-muted font-mono" style="font-size:11px;">{{ $sched->shift?->start_time }}-{{ $sched->shift?->end_time }}</div>
                                        @if($sched->attendance)
                                            <span class="badge badge-info">{{ ucfirst($sched->attendance->status) }}</span>
                                        @elseif($canManage)
                                            <form method="POST" action="{{ route('schedules.destroy', $sched) }}" style="margin-top:4px;" data-confirm="Hapus jadwal ini?">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-secondary btn-sm" style="padding:1px 6px;font-size:10px;">Hapus</button>
                                            </form>
                                        @endif
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="8" class="empty-state">Tidak ada data karyawan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $employees->links() }}
    </div>
</div>

@if($canManage)
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Penugasan Shift Karyawan</h2>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('schedules.store') }}">
            @csrf
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="assign_employees">Pilih Karyawan <span class="required-mark">*</span></label>
                    <select id="assign_employees" name="employee_ids[]" multiple size="7" class="form-control" required>
                        @foreach($assignableEmployees as $emp)
                            <option value="{{ $emp->id }}">{{ $emp->employee_code }} — {{ $emp->full_name }} ({{ $emp->department?->code }})</option>
                        @endforeach
                    </select>
                    <div class="form-help">Tahan Ctrl/Shift untuk memilih lebih dari satu karyawan.</div>
                </div>

                <div>
                    <div class="form-group">
                        <label class="form-label" for="assign_shift">Shift <span class="required-mark">*</span></label>
                        <select id="assign_shift" name="shift_id" class="form-control" required>
                            @foreach($shifts as $s)
                                <option value="{{ $s->id }}">{{ $s->code }} — {{ $s->name }} ({{ $s->start_time }}–{{ $s->end_time }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-grid mt-2">
                        <div class="form-group">
                            <label class="form-label" for="start_date">Dari Tanggal <span class="required-mark">*</span></label>
                            <input id="start_date" type="date" name="start_date" value="{{ now()->toDateString() }}" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="end_date">Sampai Tanggal <span class="required-mark">*</span></label>
                            <input id="end_date" type="date" name="end_date" value="{{ now()->toDateString() }}" class="form-control" required>
                        </div>
                    </div>
                    <div class="form-group mt-2">
                        <label class="form-label" for="work_location_id">Lokasi Kerja (Opsional, default profil)</label>
                        <select id="work_location_id" name="work_location_id" class="form-control">
                            <option value="">-- Gunakan Lokasi Default Karyawan --</option>
                            @foreach($workLocations as $loc)
                                <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group mt-2">
                        <label class="form-label" for="notes">Catatan</label>
                        <input id="notes" type="text" name="notes" class="form-control">
                    </div>
                </div>
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-primary">Tetapkan Jadwal Shift</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection
