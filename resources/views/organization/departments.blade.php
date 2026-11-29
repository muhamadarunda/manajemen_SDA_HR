@extends('layouts.app')

@section('title', 'Manajemen Departemen')

@section('content')
<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Daftar Departemen</h2>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Departemen</th>
                            <th>Jabatan</th>
                            <th>Karyawan</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($departments as $dept)
                            <tr>
                                <td class="font-mono">{{ $dept->code }}</td>
                                <td>
                                    <div style="font-weight:600;">{{ $dept->name }}</div>
                                    <div class="text-muted" style="font-size:12px;">{{ $dept->description }}</div>
                                </td>
                                <td>{{ $dept->positions_count }}</td>
                                <td>{{ $dept->employees_count }}</td>
                                <td>
                                    <span class="badge {{ $dept->is_active ? 'badge-success' : 'badge-neutral' }}">
                                        {{ $dept->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td>
                                    <button type="button" class="btn btn-secondary btn-sm" onclick="editDept({{ $dept->id }}, @js($dept->code), @js($dept->name), @js($dept->description), {{ $dept->is_active ? 'true' : 'false' }})">Edit</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="empty-state">Belum ada data departemen.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $departments->links() }}
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title" id="dept-form-title">Tambah Departemen Baru</h2>
        </div>
        <div class="card-body">
            <form id="dept-form" method="POST" action="{{ route('departments.store') }}">
                @csrf
                <input type="hidden" id="dept-method" name="_method" value="POST" disabled>

                <div class="form-group">
                    <label class="form-label" for="dept_code">Kode Departemen <span class="required-mark">*</span></label>
                    <input id="dept_code" type="text" name="code" class="form-control" required placeholder="PROD">
                </div>

                <div class="form-group">
                    <label class="form-label" for="dept_name">Nama Departemen <span class="required-mark">*</span></label>
                    <input id="dept_name" type="text" name="name" class="form-control" required placeholder="Production">
                </div>

                <div class="form-group">
                    <label class="form-label" for="dept_desc">Deskripsi</label>
                    <textarea id="dept_desc" name="description" rows="2" class="form-control"></textarea>
                </div>

                <div class="form-group" id="dept-active-wrap" style="display:none;">
                    <label style="display:flex;align-items:center;gap:8px;font-size:13px;">
                        <input id="dept_active" type="checkbox" name="is_active" value="1" checked>
                        <span>Departemen Aktif</span>
                    </label>
                </div>

                <div class="flex-gap">
                    <button type="submit" class="btn btn-primary">Simpan</button>
                    <button type="button" id="dept-cancel-edit" class="btn btn-secondary" style="display:none;" onclick="resetDeptForm()">Batal Edit</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editDept(id, code, name, desc, active) {
    document.getElementById('dept-form-title').textContent = 'Edit Departemen: ' + code;
    const form = document.getElementById('dept-form');
    form.action = '/departments/' + id;
    const m = document.getElementById('dept-method');
    m.disabled = false;
    m.value = 'PUT';
    document.getElementById('dept_code').value = code;
    document.getElementById('dept_name').value = name;
    document.getElementById('dept_desc').value = desc || '';
    document.getElementById('dept_active').checked = active;
    document.getElementById('dept-active-wrap').style.display = 'block';
    document.getElementById('dept-cancel-edit').style.display = 'inline-flex';
}
function resetDeptForm() {
    document.getElementById('dept-form-title').textContent = 'Tambah Departemen Baru';
    const form = document.getElementById('dept-form');
    form.action = '{{ route('departments.store') }}';
    document.getElementById('dept-method').disabled = true;
    form.reset();
    document.getElementById('dept-active-wrap').style.display = 'none';
    document.getElementById('dept-cancel-edit').style.display = 'none';
}
</script>
@endsection
