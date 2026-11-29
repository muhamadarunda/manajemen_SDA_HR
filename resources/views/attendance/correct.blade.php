@extends('layouts.app')

@section('title', 'Koreksi Absensi')

@section('breadcrumbs')
    <a href="{{ route('attendance.monitor') }}">Monitoring Absensi</a> / <span>Koreksi #{{ $attendance->id }}</span>
@endsection

@section('content')
<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Koreksi Catatan Absensi</h2>
            <a href="{{ route('attendance.monitor') }}" class="btn btn-secondary btn-sm">Kembali</a>
        </div>
        <div class="card-body">
            <div class="alert alert-info">
                Nilai asli check-in, check-out, dan status disimpan permanen di riwayat penyesuaian (`attendance_adjustments`) dan log audit.
            </div>

            <form method="POST" action="{{ route('attendance.correct.update', $attendance) }}">
                @csrf
                @method('PUT')

                <div class="form-group">
                    <label class="form-label">Karyawan</label>
                    <input type="text" class="form-control" readonly value="{{ $attendance->employee?->employee_code }} — {{ $attendance->employee?->full_name }} ({{ $attendance->work_date->format('Y-m-d') }})">
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label" for="check_in_at">Check-In Baru</label>
                        <input id="check_in_at" type="datetime-local" name="check_in_at" value="{{ old('check_in_at', $attendance->check_in_at?->format('Y-m-d\TH:i')) }}" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="check_out_at">Check-Out Baru</label>
                        <input id="check_out_at" type="datetime-local" name="check_out_at" value="{{ old('check_out_at', $attendance->check_out_at?->format('Y-m-d\TH:i')) }}" class="form-control">
                    </div>
                </div>

                <div class="form-group mt-2">
                    <label class="form-label" for="status">Status Baru <span class="required-mark">*</span></label>
                    <select id="status" name="status" class="form-control" required>
                        @foreach(App\Models\Attendance::STATUSES as $key => $label)
                            <option value="{{ $key }}" @selected(old('status', $attendance->status) === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="reason">Alasan Koreksi (Wajib) <span class="required-mark">*</span></label>
                    <textarea id="reason" name="reason" rows="3" class="form-control" required placeholder="Contoh: Kendala sinyal GPS di dalam area gudang, dikonfirmasi oleh supervisor...">{{ old('reason') }}</textarea>
                </div>

                <button type="submit" class="btn btn-primary">Simpan Koreksi Absensi</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Riwayat Koreksi Sebelumnya</h2>
        </div>
        <div class="card-body">
            @forelse($attendance->adjustments as $adj)
                <div style="border-bottom:1px solid var(--border-color);padding-bottom:10px;margin-bottom:10px;font-size:12px;">
                    <div style="font-weight:600;">{{ $adj->created_at?->format('d M Y H:i') }} oleh {{ $adj->adjustedByUser?->name }}</div>
                    <div>Status: <code>{{ $adj->original_status }}</code> &rarr; <code>{{ $adj->new_status }}</code></div>
                    <div>Alasan: {{ $adj->reason }}</div>
                </div>
            @empty
                <div class="empty-state">Belum ada koreksi manual pada catatan ini.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
