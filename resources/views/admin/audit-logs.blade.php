@extends('layouts.app')

@section('title', 'Log Audit Sistem')

@section('content')
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Jejak Audit Aplikasi (Immutable)</h2>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('audit-logs.index') }}" class="filter-bar">
            <div class="filter-group">
                <label for="action">Aksi</label>
                <input id="action" type="text" name="action" value="{{ request('action') }}" class="form-control" placeholder="login, payroll_published...">
            </div>
            <div class="filter-group">
                <label for="entity_type">Entitas</label>
                <select id="entity_type" name="entity_type" class="form-control">
                    <option value="">Semua Entitas</option>
                    @foreach($entityTypes as $et)
                        <option value="{{ $et }}" @selected(request('entity_type') === $et)>{{ $et }}</option>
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
                        <th>Waktu</th>
                        <th>Aktor</th>
                        <th>Aksi</th>
                        <th>Entitas</th>
                        <th>Deskripsi</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr>
                            <td class="font-mono" style="font-size:12px;">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                            <td>{{ $log->actor?->email ?? 'System' }}</td>
                            <td><span class="badge badge-neutral">{{ $log->action }}</span></td>
                            <td class="font-mono" style="font-size:12px;">{{ $log->entity_type }}{{ $log->entity_id ? '#'.$log->entity_id : '' }}</td>
                            <td>{{ $log->description }}</td>
                            <td class="font-mono" style="font-size:11px;">{{ $log->ip_address }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty-state">Tidak ada log audit.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $logs->links() }}
    </div>
</div>
@endsection
