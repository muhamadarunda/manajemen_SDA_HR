@extends('layouts.app')

@section('title', 'Profil Karyawan: ' . $employee->full_name)

@section('breadcrumbs')
    @if(auth()->user()->can('viewAny', App\Models\Employee::class))
        <a href="{{ route('employees.index') }}">Karyawan</a> /
    @endif
    <span>{{ $employee->employee_code }}</span>
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <div class="flex-gap">
            @if($employee->profile_photo_path)
                @php
                    $photoSrc = str_starts_with($employee->profile_photo_path, 'data:')
                        ? $employee->profile_photo_path
                        : asset('storage/' . $employee->profile_photo_path);
                @endphp
                <img src="{{ $photoSrc }}" alt="{{ $employee->full_name }}" style="width:48px;height:48px;border-radius:6px;object-fit:cover;border:1px solid var(--border-color);">
            @endif
            <div>
                <h2 class="card-title">{{ $employee->full_name }}</h2>
                <div class="text-muted" style="font-size:12px;">
                    <span class="font-mono">{{ $employee->employee_code }}</span> &bull; {{ $employee->position?->title }} &bull; {{ $employee->department?->name }}
                </div>
            </div>
        </div>
        <div class="flex-gap">
            @can('update', $employee)
                <a href="{{ route('employees.edit', $employee) }}" class="btn btn-primary btn-sm">Edit Data</a>
            @endcan
            @if($employee->is_active && auth()->user()->can('deactivate', $employee))
                <button type="button" class="btn btn-danger btn-sm" onclick="document.getElementById('deactivate-box').style.display='block'">Nonaktifkan</button>
            @endif
        </div>
    </div>

    <div class="card-body">
        @if(!$employee->is_active)
            <div class="alert alert-warning">
                Karyawan ini berstatus <strong>Nonaktif</strong> sejak {{ $employee->deactivated_at?->format('d M Y H:i') }}. Alasan: {{ $employee->deactivation_reason }}
            </div>
        @endif

        <div id="deactivate-box" style="display:none;" class="alert alert-danger">
            <form method="POST" action="{{ route('employees.deactivate', $employee) }}" data-confirm="Nonaktifkan karyawan ini secara logis? Riwayat absensi & payroll tetap dipertahankan.">
                @csrf
                <div style="font-weight:600;margin-bottom:8px;">Penonaktifan Logis Karyawan</div>
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Status Akhir</label>
                        <select name="employment_status" class="form-control">
                            <option value="resigned">Resigned (Mengundurkan Diri)</option>
                            <option value="terminated">Terminated (Diberhentikan)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Alasan Penonaktifan <span class="required-mark">*</span></label>
                        <input type="text" name="deactivation_reason" class="form-control" required placeholder="Contoh: Pengunduran diri per tanggal...">
                    </div>
                </div>
                <div class="mt-2 flex-gap">
                    <button type="submit" class="btn btn-danger btn-sm">Konfirmasi Nonaktifkan</button>
                    <button type="button" class="btn btn-secondary btn-sm" onclick="document.getElementById('deactivate-box').style.display='none'">Batal</button>
                </div>
            </form>
        </div>

        <div class="grid-2">
            <div>
                <h3 style="font-size:13px;font-weight:600;margin:0 0 10px;color:var(--text-secondary);">DATA PRIBADI</h3>
                <table class="data-table">
                    <tr><th style="width:160px;">Email</th><td>{{ $employee->email }}</td></tr>
                    <tr><th>Telepon</th><td>{{ $employee->phone ?? '-' }}</td></tr>
                    <tr><th>Jenis Kelamin</th><td>{{ $employee->gender === 'male' ? 'Laki-laki' : 'Perempuan' }}</td></tr>
                    <tr><th>Tanggal Lahir</th><td>{{ $employee->date_of_birth?->format('d M Y') ?? '-' }}</td></tr>
                    <tr><th>Alamat</th><td>{{ $employee->address ?? '-' }}</td></tr>
                    <tr><th>Kontak Darurat</th><td>{{ $employee->emergency_contact_name ? "{$employee->emergency_contact_name} ({$employee->emergency_contact_relation}) - {$employee->emergency_contact_phone}" : '-' }}</td></tr>
                    <tr><th>Pendidikan</th><td>{{ $employee->education_level ? "{$employee->education_level} - {$employee->education_institution}" : '-' }}</td></tr>
                </table>
            </div>
            <div>
                <h3 style="font-size:13px;font-weight:600;margin:0 0 10px;color:var(--text-secondary);">DATA KEPEGAWAIAN</h3>
                <table class="data-table">
                    <tr><th style="width:160px;">Status Kerja</th><td>{{ App\Models\Employee::STATUSES[$employee->employment_status] ?? $employee->employment_status }}</td></tr>
                    <tr><th>Tipe Kerja</th><td>{{ App\Models\Employee::TYPES[$employee->employment_type] ?? $employee->employment_type }}</td></tr>
                    <tr><th>Tanggal Bergabung</th><td>{{ $employee->join_date?->format('d M Y') }}</td></tr>
                    <tr><th>Kontrak</th><td>{{ $employee->contract_start?->format('d M Y') ?? '-' }} s/d {{ $employee->contract_end?->format('d M Y') ?? '-' }}</td></tr>
                    <tr><th>Supervisor</th><td>{{ $employee->supervisor?->full_name ?? '-' }}</td></tr>
                    <tr><th>Lokasi Kerja</th><td>{{ $employee->workLocation?->name ?? '-' }}</td></tr>
                    <tr><th>Status Biometrik</th><td>{{ $employee->faceProfile ? ucfirst(str_replace('_', ' ', $employee->faceProfile->status)) : 'Belum Terdaftar' }}</td></tr>
                    <tr>
                        <th>Rekening Bank</th>
                        <td>
                            @if($canViewBank)
                                {{ $employee->bank_name ? "{$employee->bank_name} — {$employee->bank_account_number} ({$employee->bank_account_holder})" : '-' }}
                            @else
                                <span class="text-muted">Terbatas (Hanya Karyawan / HR Manager / Payroll)</span>
                            @endif
                        </td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Riwayat Perubahan Data Karyawan</h2>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Jenis</th>
                        <th>Kolom</th>
                        <th>Nilai Lama</th>
                        <th>Nilai Baru</th>
                        <th>Diubah Oleh</th>
                        <th>Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($employee->histories as $hist)
                        <tr>
                            <td>{{ $hist->created_at?->format('d M Y H:i') }}</td>
                            <td><span class="badge badge-neutral">{{ $hist->change_type }}</span></td>
                            <td class="font-mono">{{ $hist->field_name }}</td>
                            <td>{{ $hist->old_value ?? '-' }}</td>
                            <td>{{ $hist->new_value ?? '-' }}</td>
                            <td>{{ $hist->actor?->name ?? 'Sistem' }}</td>
                            <td>{{ $hist->notes ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty-state">Belum ada riwayat perubahan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
