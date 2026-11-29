@extends('layouts.app')

@section('title', 'Jadwal Kerja Saya')

@section('content')
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Jadwal Shift Saya — {{ $employee->full_name }}</h2>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Tanggal Kerja</th>
                        <th>Shift</th>
                        <th>Waktu Mulai</th>
                        <th>Waktu Selesai</th>
                        <th>Lokasi Kerja</th>
                        <th>Status Absensi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($schedules as $sched)
                        <tr>
                            <td class="font-mono">{{ $sched->work_date->format('Y-m-d (D)') }}</td>
                            <td>
                                <strong>{{ $sched->shift?->name }}</strong>
                                <span class="badge badge-neutral">{{ $sched->shift?->code }}</span>
                                @if($sched->shift?->crosses_midnight)
                                    <span class="badge badge-info">Lintas Tengah Malam</span>
                                @endif
                            </td>
                            <td class="font-mono">{{ $sched->starts_at->format('d M Y H:i') }}</td>
                            <td class="font-mono">{{ $sched->ends_at->format('d M Y H:i') }}</td>
                            <td>{{ $sched->workLocation?->name ?? $employee->workLocation?->name ?? '-' }}</td>
                            <td>
                                @if($sched->attendance)
                                    <span class="badge badge-success">{{ App\Models\Attendance::STATUSES[$sched->attendance->status] ?? $sched->attendance->status }}</span>
                                @else
                                    <span class="badge badge-neutral">Belum Ada Catatan</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty-state">Belum ada jadwal kerja yang ditetapkan untuk Anda.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $schedules->links() }}
    </div>
</div>
@endsection
