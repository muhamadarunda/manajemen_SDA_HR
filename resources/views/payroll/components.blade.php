@extends('layouts.app')

@section('title', 'Komponen Gaji')

@section('content')
<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Master Komponen Gaji &amp; Potongan</h2>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Komponen</th>
                            <th>Tipe</th>
                            <th class="text-right">Default (Rp)</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($components as $comp)
                            <tr>
                                <td class="font-mono">{{ $comp->code }}</td>
                                <td style="font-weight:600;">{{ $comp->name }}</td>
                                <td>
                                    <span class="badge {{ $comp->type === 'income' ? 'badge-success' : 'badge-danger' }}">
                                        {{ $comp->type === 'income' ? 'Pendapatan' : 'Potongan' }}
                                    </span>
                                </td>
                                <td class="text-right font-mono">{{ number_format($comp->default_amount, 0, ',', '.') }}</td>
                                <td>
                                    <span class="badge {{ $comp->is_active ? 'badge-success' : 'badge-neutral' }}">
                                        {{ $comp->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td>
                                    <button type="button" class="btn btn-secondary btn-sm" onclick="editComp(@js($comp))">Edit</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="empty-state">Belum ada komponen gaji.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $components->links() }}
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title" id="comp-title">Tambah Komponen Gaji</h2>
        </div>
        <div class="card-body">
            <form id="comp-form" method="POST" action="{{ route('payroll.components.store') }}">
                @csrf
                <input type="hidden" id="comp-method" name="_method" value="PUT" disabled>

                <div class="form-group">
                    <label class="form-label" for="c_code">Kode <span class="required-mark">*</span></label>
                    <input id="c_code" type="text" name="code" class="form-control" required placeholder="MEAL_ALLOW">
                </div>
                <div class="form-group">
                    <label class="form-label" for="c_name">Nama Komponen <span class="required-mark">*</span></label>
                    <input id="c_name" type="text" name="name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="c_type">Jenis <span class="required-mark">*</span></label>
                    <select id="c_type" name="type" class="form-control" required>
                        <option value="income">Pendapatan (Income)</option>
                        <option value="deduction">Potongan (Deduction)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="c_amount">Nominal Default (Rp) <span class="required-mark">*</span></label>
                    <input id="c_amount" type="number" name="default_amount" value="0" min="0" step="1000" class="form-control" required>
                </div>
                <div class="form-group">
                    <label style="display:flex;align-items:center;gap:8px;font-size:13px;margin-bottom:6px;">
                        <input id="c_fixed" type="checkbox" name="is_fixed" value="1" checked>
                        <span>Komponen Tetap Bulanan</span>
                    </label>
                    <label id="comp-active-wrap" style="display:none;align-items:center;gap:8px;font-size:13px;">
                        <input id="c_active" type="checkbox" name="is_active" value="1" checked>
                        <span>Aktif</span>
                    </label>
                </div>

                <div class="flex-gap">
                    <button type="submit" class="btn btn-primary">Simpan</button>
                    <button type="button" id="comp-cancel" class="btn btn-secondary" style="display:none;" onclick="resetComp()">Batal Edit</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editComp(comp) {
    document.getElementById('comp-title').textContent = 'Edit Komponen: ' + comp.code;
    document.getElementById('comp-form').action = '/payroll/components/' + comp.id;
    document.getElementById('comp-method').disabled = false;
    document.getElementById('c_code').value = comp.code;
    document.getElementById('c_code').readOnly = true;
    document.getElementById('c_name').value = comp.name;
    document.getElementById('c_type').value = comp.type;
    document.getElementById('c_amount').value = comp.default_amount;
    document.getElementById('c_fixed').checked = Boolean(comp.is_fixed);
    document.getElementById('c_active').checked = Boolean(comp.is_active);
    document.getElementById('comp-active-wrap').style.display = 'flex';
    document.getElementById('comp-cancel').style.display = 'inline-flex';
}
function resetComp() {
    document.getElementById('comp-title').textContent = 'Tambah Komponen Gaji';
    document.getElementById('comp-form').action = '{{ route('payroll.components.store') }}';
    document.getElementById('comp-method').disabled = true;
    document.getElementById('c_code').readOnly = false;
    document.getElementById('comp-form').reset();
    document.getElementById('comp-active-wrap').style.display = 'none';
    document.getElementById('comp-cancel').style.display = 'none';
}
</script>
@endsection
