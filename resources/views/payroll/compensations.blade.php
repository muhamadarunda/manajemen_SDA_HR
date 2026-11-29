@extends('layouts.app')

@section('title', 'Kompensasi Karyawan')

@section('content')
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Pengaturan Komponen Gaji Per Karyawan</h2>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('payroll.compensations.index') }}" class="filter-bar">
            <div class="filter-group" style="flex:1;min-width:220px;">
                <label for="search">Cari Karyawan</label>
                <input id="search" type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="ID atau Nama karyawan...">
            </div>
            <div class="filter-group" style="min-width:auto;">
                <button type="submit" class="btn btn-primary">Cari</button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Karyawan</th>
                        <th>Departemen / Jabatan</th>
                        <th>Komponen Gaji (Rp)</th>
                        <th>Simpan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($employees as $emp)
                        @php
                            $empCompMap = $emp->salaryComponents->keyBy('salary_component_id');
                        @endphp
                        <tr>
                            <td>
                                <div style="font-weight:600;">{{ $emp->full_name }}</div>
                                <div class="text-muted font-mono" style="font-size:12px;">{{ $emp->employee_code }}</div>
                            </td>
                            <td>
                                <div>{{ $emp->department?->name }}</div>
                                <div class="text-muted" style="font-size:12px;">{{ $emp->position?->title }}</div>
                            </td>
                            <td colspan="2">
                                <form method="POST" action="{{ route('payroll.compensations.update', $emp) }}" class="flex-gap" style="align-items:flex-end;">
                                    @csrf
                                    @method('PUT')
                                    @foreach($components as $comp)
                                        @php
                                            $existingAmount = $empCompMap->get($comp->id)?->amount ?? 0;
                                        @endphp
                                        <div style="min-width:130px;">
                                            <label style="display:block;font-size:11px;color:var(--text-secondary);">{{ $comp->name }}</label>
                                            <input type="number" name="amounts[{{ $comp->id }}]" value="{{ (int) $existingAmount }}" min="0" step="1000" class="form-control" style="padding:4px 7px;font-size:12px;">
                                        </div>
                                    @endforeach
                                    <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty-state">Tidak ada karyawan aktif.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $employees->links() }}
    </div>
</div>
@endsection
