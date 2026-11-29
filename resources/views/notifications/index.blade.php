@extends('layouts.app')

@section('title', 'Notifikasi')

@section('content')
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Kotak Masuk Notifikasi</h2>
        <form method="POST" action="{{ route('notifications.read-all') }}">
            @csrf
            <button type="submit" class="btn btn-secondary btn-sm">Tandai Semua Dibaca</button>
        </form>
    </div>
    <div class="card-body">
        @forelse($notifications as $notif)
            <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;padding:12px;border-bottom:1px solid var(--border-color);background:{{ $notif->is_read ? '#ffffff' : '#f8fafc' }};">
                <div>
                    <div style="font-weight:600;">
                        @if(!$notif->is_read)<span class="badge badge-info">Belum Dibaca</span>@endif
                        {{ $notif->title }}
                    </div>
                    <div style="font-size:13px;color:var(--text-secondary);margin-top:2px;">{{ $notif->message }}</div>
                    <div style="font-size:11px;color:var(--text-muted);margin-top:3px;">{{ $notif->created_at?->format('d M Y H:i') }}</div>
                </div>
                <form method="POST" action="{{ route('notifications.read', $notif) }}">
                    @csrf
                    <button type="submit" class="btn btn-secondary btn-sm">{{ $notif->action_url ? 'Buka' : 'Tandai Dibaca' }}</button>
                </form>
            </div>
        @empty
            <div class="empty-state">Tidak ada notifikasi untuk Anda.</div>
        @endforelse

        {{ $notifications->links() }}
    </div>
</div>
@endsection
