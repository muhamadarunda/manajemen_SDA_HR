@extends('layouts.app')

@section('title', 'Master Shift Kerja')

@section('content')
<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Daftar Shift Kerja</h2>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Shift</th>
                            <th>Jam Kerja</th>
                            <th>Istirahat</th>
                            <th>Toleransi</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($shifts as $shift)
                            <tr>
                                <td class="font-mono">{{ $shift->code }}</td>
                                <td>
                                    <div style="font-weight:600;">{{ $shift->name }}</div>
                                    @if($shift->crosses_midnight)
                                        <span class="badge badge-info">Lintas Tengah Malam</span>
                                    @endif
                                </td>
                                <td class="font-mono">{{ $shift->start_time }} – {{ $shift->end_time }}</td>
                                <td class="font-mono">{{ $shift->break_start ? "{$shift->break_start}–{$shift->break_end}" : '-' }}</td>
                                <td>{{ $shift->grace_period_minutes }} mnt</td>
                                <td>
                                    <span class="badge {{ $shift->is_active ? 'badge-success' : 'badge-neutral' }}">
                                        {{ $shift->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td>
                                    <button type="button" class="btn btn-secondary btn-sm" onclick="editShift(@js($shift))">Edit</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="empty-state">Belum ada master shift.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $shifts->links() }}
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title" id="shift-form-title">Tambah Shift Baru</h2>
        </div>
        <div class="card-body">
            <form id="shift-form" method="POST" action="{{ route('shifts.store') }}">
                @csrf
                <input type="hidden" id="shift-method" name="_method" value="PUT" disabled>

                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label" for="s_code">Kode Shift <span class="required-mark">*</span></label>
                        <input id="s_code" type="text" name="code" class="form-control" required placeholder="NIGHT">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="s_name">Nama Shift <span class="required-mark">*</span></label>
                        <input id="s_name" type="text" name="name" class="form-control" required placeholder="Shift Malam">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="s_start">Jam Mulai (HH:MM) <span class="required-mark">*</span></label>
                        <input id="s_start" type="time" name="start_time" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="s_end">Jam Selesai (HH:MM) <span class="required-mark">*</span></label>
                        <input id="s_end" type="time" name="end_time" class="form-control" required>
                        <div class="form-help">Jika jam selesai &le; jam mulai, otomatis dihitung lintas tengah malam.</div>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="s_bstart">Mulai Istirahat</label>
                        <input id="s_bstart" type="time" name="break_start" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="s_bend">Selesai Istirahat</label>
                        <input id="s_bend" type="time" name="break_end" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="s_grace">Grace Period Telat (menit)</label>
                        <input id="s_grace" type="number" name="grace_period_minutes" value="15" min="0" max="120" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="s_early">Check-in Awal (menit)</label>
                        <input id="s_early" type="number" name="early_check_in_minutes" value="60" min="0" max="240" class="form-control" required>
                    </div>
                    <div class="form-group full-width" id="shift-active-wrap" style="display:none;">
                        <label style="display:flex;align-items:center;gap:8px;font-size:13px;">
                            <input id="s_active" type="checkbox" name="is_active" value="1" checked>
                            <span>Shift Aktif</span>
                        </label>
                    </div>
                </div>

                <div class="mt-4 flex-gap">
                    <button type="submit" class="btn btn-primary">Simpan Shift</button>
                    <button type="button" id="shift-cancel-edit" class="btn btn-secondary" style="display:none;" onclick="resetShiftForm()">Batal Edit</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editShift(shift) {
    document.getElementById('shift-form-title').textContent = 'Edit Shift: ' + shift.code;
    const form = document.getElementById('shift-form');
    form.action = '/shifts/' + shift.id;
    document.getElementById('shift-method').disabled = false;
    document.getElementById('s_code').value = shift.code;
    document.getElementById('s_name').value = shift.name;
    document.getElementById('s_start').value = shift.start_time;
    document.getElementById('s_end').value = shift.end_time;
    document.getElementById('s_bstart').value = shift.break_start || '';
    document.getElementById('s_bend').value = shift.break_end || '';
    document.getElementById('s_grace').value = shift.grace_period_minutes;
    document.getElementById('s_early').value = shift.early_check_in_minutes;
    document.getElementById('s_active').checked = Boolean(shift.is_active);
    document.getElementById('shift-active-wrap').style.display = 'block';
    document.getElementById('shift-cancel-edit').style.display = 'inline-flex';
}
function resetShiftForm() {
    document.getElementById('shift-form-title').textContent = 'Tambah Shift Baru';
    const form = document.getElementById('shift-form');
    form.action = '{{ route('shifts.store') }}';
    document.getElementById('shift-method').disabled = true;
    form.reset();
    document.getElementById('shift-active-wrap').style.display = 'none';
    document.getElementById('shift-cancel-edit').style.display = 'none';
}
</script>
@endsection
