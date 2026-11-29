@extends('layouts.app')

@section('title', 'Pengguna & Hak Akses')

@section('content')
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Manajemen Akun Pengguna</h2>
        <a href="{{ route('users.create') }}" class="btn btn-primary btn-sm">+ Tambah Pengguna</a>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('users.index') }}" class="filter-bar">
            <div class="filter-group" style="flex:1;min-width:200px;">
                <label for="search">Cari Nama / Email</label>
                <input id="search" type="text" name="search" value="{{ request('search') }}" class="form-control">
            </div>
            <div class="filter-group">
                <label for="role">Role</label>
                <select id="role" name="role" class="form-control">
                    <option value="">Semua Role</option>
                    @foreach(App\Models\User::ROLES as $key => $label)
                        <option value="{{ $key }}" @selected(request('role') === $key)>{{ $label }}</option>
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
                        <th>Nama &amp; Email</th>
                        <th>Role</th>
                        <th>Karyawan Terkait</th>
                        <th>Izin Sensitif</th>
                        <th>Status</th>
                        <th>Login Terakhir</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $u)
                        <tr>
                            <td>
                                <div style="font-weight:600;">{{ $u->name }}</div>
                                <div class="text-muted" style="font-size:12px;">{{ $u->email }}</div>
                            </td>
                            <td><span class="badge badge-info">{{ $u->roleLabel() }}</span></td>
                            <td>{{ $u->employee?->employee_code ?? '-' }}</td>
                            <td>
                                @if($u->canAccessPayroll()) <span class="badge badge-warning">Payroll</span> @endif
                                @if($u->canAccessBiometrics()) <span class="badge badge-warning">Biometrik</span> @endif
                                @if(!$u->canAccessPayroll() && !$u->canAccessBiometrics()) <span class="text-muted">-</span> @endif
                            </td>
                            <td>
                                <span class="badge {{ $u->is_active ? 'badge-success' : 'badge-danger' }}">
                                    {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td>{{ $u->last_login_at?->format('d M Y H:i') ?? '-' }}</td>
                            <td>
                                <a href="{{ route('users.edit', $u) }}" class="btn btn-secondary btn-sm">Edit</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty-state">Tidak ada pengguna ditemukan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $users->links() }}
    </div>
</div>
@endsection
