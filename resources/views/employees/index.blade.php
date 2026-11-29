@extends('layouts.app')

@section('title', auth()->user()->role === 'supervisor' ? 'Anggota Tim' : 'Data Karyawan')

@section('content')
<div class="card">
    <div class="card-header">
        <h2 class="card-title">{{ auth()->user()->role === 'supervisor' ? 'Daftar Anggota Tim' : 'Direktori Karyawan' }}</h2>
        @can('create', App\Models\Employee::class)
            <a href="{{ route('employees.create') }}" class="btn btn-primary btn-sm">+ Tambah Karyawan</a>
        @endcan
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('employees.index') }}" class="filter-bar">
            <div class="filter-group" style="flex:1;min-width:200px;">
                <label for="search">Cari (ID / Nama / Email)</label>
                <input id="search" type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Ketik kata kunci...">
            </div>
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
                <label for="position_id">Jabatan</label>
                <select id="position_id" name="position_id" class="form-control">
                    <option value="">Semua Jabatan</option>
                    @foreach($positions as $pos)
                        <option value="{{ $pos->id }}" @selected(request('position_id') == $pos->id)>{{ $pos->title }}</option>
                    @endforeach
                </select>
            </div>
            <div class="filter-group">
                <label for="employment_status">Status Kerja</label>
                <select id="employment_status" name="employment_status" class="form-control">
                    <option value="">Semua Status</option>
                    @foreach(App\Models\Employee::STATUSES as $key => $label)
                        <option value="{{ $key }}" @selected(request('employment_status') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="filter-group" style="min-width:auto;">
                <button type="submit" class="btn btn-primary">Filter</button>
            </div>
            @if(request()->hasAny(['search', 'department_id', 'position_id', 'employment_status']))
                <div class="filter-group" style="min-width:auto;">
                    <a href="{{ route('employees.index') }}" class="btn btn-secondary">Reset</a>
                </div>
            @endif
        </form>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama Lengkap</th>
                        <th>Departemen</th>
                        <th>Jabatan</th>
                        <th>Tipe</th>
                        <th>Status</th>
                        <th>Biometrik Wajah</th>
                        <th>Lokasi Kerja</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($employees as $emp)
                        <tr>
                            <td class="font-mono">{{ $emp->employee_code }}</td>
                            <td>
                                <div style="font-weight:600;">{{ $emp->full_name }}</div>
                                <div class="text-muted" style="font-size:12px;">{{ $emp->email }}</div>
                            </td>
                            <td>{{ $emp->department?->name }}</td>
                            <td>{{ $emp->position?->title }}</td>
                            <td>{{ ucfirst(str_replace('_', ' ', $emp->employment_type)) }}</td>
                            <td>
                                @php
                                    $badge = match($emp->employment_status) {
                                        'permanent' => 'badge-success',
                                        'contract', 'probation' => 'badge-info',
                                        default => 'badge-danger',
                                    };
                                @endphp
                                <span class="badge {{ $badge }}">{{ App\Models\Employee::STATUSES[$emp->employment_status] ?? $emp->employment_status }}</span>
                                @if(!$emp->is_active)
                                    <span class="badge badge-neutral">Nonaktif</span>
                                @endif
                            </td>
                            <td>
                                @if($emp->faceProfile?->status === 'active')
                                    <span class="badge badge-success">Terdaftar</span>
                                @elseif($emp->faceProfile?->status === 'needs_reregistration')
                                    <span class="badge badge-warning">Daftar Ulang</span>
                                @elseif($emp->faceProfile?->status === 'revoked')
                                    <span class="badge badge-danger">Dicabut</span>
                                @else
                                    <span class="badge badge-neutral">Belum</span>
                                @endif
                            </td>
                            <td>{{ $emp->workLocation?->name ?? '-' }}</td>
                            <td>
                                <div class="table-actions">
                                    <a href="{{ route('employees.show', $emp) }}" class="btn btn-secondary btn-sm">Detail</a>
                                    @can('update', $emp)
                                        <a href="{{ route('employees.edit', $emp) }}" class="btn btn-secondary btn-sm">Edit</a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="empty-state">Tidak ada data karyawan yang sesuai filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $employees->links() }}
    </div>
</div>
@endsection
