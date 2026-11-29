@extends('layouts.app')

@section('title', 'Dashboard Administrator Sistem')

@section('content')
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-label">Total Akun Pengguna</div>
        <div class="stat-value">{{ $totalUsers }}</div>
        <div class="stat-sub">Aktif: {{ $activeUsers }} &bull; Nonaktif: {{ $totalUsers - $activeUsers }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Lokasi Kerja Terkonfigurasi GPS</div>
        <div class="stat-value">{{ $configuredLocations }} / {{ $totalLocations }}</div>
        <div class="stat-sub">Lokasi aktif dengan koordinat terpasang</div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Aktivitas Audit Sistem Terbaru</h2>
        <a href="{{ route('audit-logs.index') }}" class="btn btn-secondary btn-sm">Lihat Semua Log</a>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Aktor</th>
                        <th>Aksi</th>
                        <th>Entitas</th>
                        <th>Deskripsi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentLogs as $log)
                        <tr>
                            <td class="font-mono" style="font-size:12px;">{{ $log->created_at?->format('d M Y H:i:s') }}</td>
                            <td>{{ $log->actor?->email ?? 'System' }}</td>
                            <td><span class="badge badge-neutral">{{ $log->action }}</span></td>
                            <td class="font-mono" style="font-size:12px;">{{ $log->entity_type }}#{{ $log->entity_id }}</td>
                            <td>{{ $log->description }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty-state">Belum ada catatan audit.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
