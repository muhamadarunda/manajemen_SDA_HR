@extends('layouts.app')

@section('title', 'Master Jenis Cuti')

@section('content')
<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Daftar Jenis Cuti</h2>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama</th>
                            <th>Kuota/Thn</th>
                            <th>Aturan</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($leaveTypes as $lt)
                            <tr>
                                <td class="font-mono">{{ $lt->code }}</td>
                                <td style="font-weight:600;">{{ $lt->name }}</td>
                                <td>{{ $lt->default_annual_quota }} hari</td>
                                <td style="font-size:12px;">
                                    {{ $lt->deducts_balance ? 'Potong Saldo' : 'Tanpa Kuota' }} &bull;
                                    {{ $lt->is_paid ? 'Dibayar' : 'Tidak Dibayar' }}
                                    @if($lt->requires_document) &bull; Wajib Lampiran @endif
                                </td>
                                <td>
                                    <span class="badge {{ $lt->is_active ? 'badge-success' : 'badge-neutral' }}">
                                        {{ $lt->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td>
                                    <button type="button" class="btn btn-secondary btn-sm" onclick="editLeaveType(@js($lt))">Edit</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="empty-state">Belum ada jenis cuti.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $leaveTypes->links() }}
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title" id="lt-title">Tambah Jenis Cuti</h2>
        </div>
        <div class="card-body">
            <form id="lt-form" method="POST" action="{{ route('leave.types.store') }}">
                @csrf
                <input type="hidden" id="lt-method" name="_method" value="PUT" disabled>

                <div class="form-group">
                    <label class="form-label" for="lt_code">Kode <span class="required-mark">*</span></label>
                    <input id="lt_code" type="text" name="code" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="lt_name">Nama Jenis Cuti <span class="required-mark">*</span></label>
                    <input id="lt_name" type="text" name="name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="lt_quota">Kuota Tahunan Default (hari) <span class="required-mark">*</span></label>
                    <input id="lt_quota" type="number" name="default_annual_quota" value="12" min="0" max="365" class="form-control" required>
                </div>
                <div class="form-group">
                    <label style="display:flex;align-items:center;gap:8px;font-size:13px;margin-bottom:6px;">
                        <input id="lt_deducts" type="checkbox" name="deducts_balance" value="1" checked>
                        <span>Memotong Saldo Cuti</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;font-size:13px;margin-bottom:6px;">
                        <input id="lt_paid" type="checkbox" name="is_paid" value="1" checked>
                        <span>Cuti Dibayar (Paid)</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;font-size:13px;margin-bottom:6px;">
                        <input id="lt_doc" type="checkbox" name="requires_document" value="1">
                        <span>Wajib Dokumen Pendukung</span>
                    </label>
                    <label id="lt-active-wrap" style="display:none;align-items:center;gap:8px;font-size:13px;">
                        <input id="lt_active" type="checkbox" name="is_active" value="1" checked>
                        <span>Aktif</span>
                    </label>
                </div>

                <div class="flex-gap">
                    <button type="submit" class="btn btn-primary">Simpan</button>
                    <button type="button" id="lt-cancel" class="btn btn-secondary" style="display:none;" onclick="resetLeaveType()">Batal Edit</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editLeaveType(lt) {
    document.getElementById('lt-title').textContent = 'Edit Jenis Cuti: ' + lt.code;
    document.getElementById('lt-form').action = '/leave-types/' + lt.id;
    document.getElementById('lt-method').disabled = false;
    document.getElementById('lt_code').value = lt.code;
    document.getElementById('lt_name').value = lt.name;
    document.getElementById('lt_quota').value = lt.default_annual_quota;
    document.getElementById('lt_deducts').checked = Boolean(lt.deducts_balance);
    document.getElementById('lt_paid').checked = Boolean(lt.is_paid);
    document.getElementById('lt_doc').checked = Boolean(lt.requires_document);
    document.getElementById('lt_active').checked = Boolean(lt.is_active);
    document.getElementById('lt-active-wrap').style.display = 'flex';
    document.getElementById('lt-cancel').style.display = 'inline-flex';
}
function resetLeaveType() {
    document.getElementById('lt-title').textContent = 'Tambah Jenis Cuti';
    document.getElementById('lt-form').action = '{{ route('leave.types.store') }}';
    document.getElementById('lt-method').disabled = true;
    document.getElementById('lt-form').reset();
    document.getElementById('lt-active-wrap').style.display = 'none';
    document.getElementById('lt-cancel').style.display = 'none';
}
</script>
@endsection
