@extends('layouts.app')

@section('title', 'Hari Libur Perusahaan')

@section('content')
<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Daftar Hari Libur</h2>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Nama Hari Libur</th>
                            <th>Jenis</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($holidays as $holiday)
                            <tr>
                                <td class="font-mono">{{ $holiday->holiday_date->format('Y-m-d') }}</td>
                                <td>
                                    <div style="font-weight:600;">{{ $holiday->name }}</div>
                                    <div class="text-muted" style="font-size:12px;">{{ $holiday->description }}</div>
                                </td>
                                <td>
                                    <span class="badge {{ $holiday->is_national ? 'badge-info' : 'badge-neutral' }}">
                                        {{ $holiday->is_national ? 'Nasional' : 'Perusahaan' }}
                                    </span>
                                </td>
                                <td>
                                    <form method="POST" action="{{ route('holidays.destroy', $holiday) }}" data-confirm="Hapus hari libur ini?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="empty-state">Belum ada hari libur terdaftar.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $holidays->links() }}
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Tambah Hari Libur</h2>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('holidays.store') }}">
                @csrf
                <div class="form-group">
                    <label class="form-label" for="holiday_date">Tanggal <span class="required-mark">*</span></label>
                    <input id="holiday_date" type="date" name="holiday_date" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="holiday_name">Nama Hari Libur <span class="required-mark">*</span></label>
                    <input id="holiday_name" type="text" name="name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="holiday_desc">Keterangan</label>
                    <textarea id="holiday_desc" name="description" rows="2" class="form-control"></textarea>
                </div>
                <div class="form-group">
                    <label style="display:flex;align-items:center;gap:8px;font-size:13px;">
                        <input type="checkbox" name="is_national" value="1" checked>
                        <span>Hari Libur Nasional</span>
                    </label>
                </div>
                <button type="submit" class="btn btn-primary">Tambah Hari Libur</button>
            </form>
        </div>
    </div>
</div>
@endsection
