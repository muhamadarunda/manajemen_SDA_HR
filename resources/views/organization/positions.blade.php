@extends('layouts.app')

@section('title', 'Manajemen Jabatan')

@section('content')
<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Daftar Jabatan</h2>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('positions.index') }}" class="filter-bar">
                <div class="filter-group" style="flex:1;">
                    <label for="filter_dept">Filter Departemen</label>
                    <select id="filter_dept" name="department_id" class="form-control">
                        <option value="">Semua Departemen</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept->id }}" @selected(request('department_id') == $dept->id)>{{ $dept->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="filter-group" style="min-width:auto;">
                    <button type="submit" class="btn btn-primary">Filter</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Jabatan</th>
                            <th>Departemen</th>
                            <th>Level</th>
                            <th>Karyawan</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($positions as $pos)
                            <tr>
                                <td class="font-mono">{{ $pos->code }}</td>
                                <td style="font-weight:600;">{{ $pos->title }}</td>
                                <td>{{ $pos->department?->name }}</td>
                                <td>{{ ucfirst($pos->level) }}</td>
                                <td>{{ $pos->employees_count }}</td>
                                <td>
                                    <span class="badge {{ $pos->is_active ? 'badge-success' : 'badge-neutral' }}">
                                        {{ $pos->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td>
                                    <button type="button" class="btn btn-secondary btn-sm" onclick="editPos({{ $pos->id }}, {{ $pos->department_id }}, @js($pos->code), @js($pos->title), @js($pos->level), {{ $pos->is_active ? 'true' : 'false' }})">Edit</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="empty-state">Belum ada data jabatan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $positions->links() }}
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title" id="pos-form-title">Tambah Jabatan Baru</h2>
        </div>
        <div class="card-body">
            <form id="pos-form" method="POST" action="{{ route('positions.store') }}">
                @csrf
                <input type="hidden" id="pos-method" name="_method" value="POST" disabled>

                <div class="form-group">
                    <label class="form-label" for="pos_dept">Departemen <span class="required-mark">*</span></label>
                    <select id="pos_dept" name="department_id" class="form-control" required>
                        @foreach($departments as $dept)
                            <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="pos_code">Kode Jabatan <span class="required-mark">*</span></label>
                    <input id="pos_code" type="text" name="code" class="form-control" required placeholder="PROD-OP">
                </div>

                <div class="form-group">
                    <label class="form-label" for="pos_title">Nama Jabatan <span class="required-mark">*</span></label>
                    <input id="pos_title" type="text" name="title" class="form-control" required placeholder="Production Operator">
                </div>

                <div class="form-group">
                    <label class="form-label" for="pos_level">Level <span class="required-mark">*</span></label>
                    <select id="pos_level" name="level" class="form-control" required>
                        <option value="operator">Operator</option>
                        <option value="staff">Staff</option>
                        <option value="supervisor">Supervisor</option>
                        <option value="manager">Manager</option>
                    </select>
                </div>

                <div class="form-group" id="pos-active-wrap" style="display:none;">
                    <label style="display:flex;align-items:center;gap:8px;font-size:13px;">
                        <input id="pos_active" type="checkbox" name="is_active" value="1" checked>
                        <span>Jabatan Aktif</span>
                    </label>
                </div>

                <div class="flex-gap">
                    <button type="submit" class="btn btn-primary">Simpan</button>
                    <button type="button" id="pos-cancel-edit" class="btn btn-secondary" style="display:none;" onclick="resetPosForm()">Batal Edit</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editPos(id, deptId, code, title, level, active) {
    document.getElementById('pos-form-title').textContent = 'Edit Jabatan: ' + code;
    const form = document.getElementById('pos-form');
    form.action = '/positions/' + id;
    const m = document.getElementById('pos-method');
    m.disabled = false;
    m.value = 'PUT';
    document.getElementById('pos_dept').value = deptId;
    document.getElementById('pos_code').value = code;
    document.getElementById('pos_title').value = title;
    document.getElementById('pos_level').value = level;
    document.getElementById('pos_active').checked = active;
    document.getElementById('pos-active-wrap').style.display = 'block';
    document.getElementById('pos-cancel-edit').style.display = 'inline-flex';
}
function resetPosForm() {
    document.getElementById('pos-form-title').textContent = 'Tambah Jabatan Baru';
    const form = document.getElementById('pos-form');
    form.action = '{{ route('positions.store') }}';
    document.getElementById('pos-method').disabled = true;
    form.reset();
    document.getElementById('pos-active-wrap').style.display = 'none';
    document.getElementById('pos-cancel-edit').style.display = 'none';
}
</script>
@endsection
