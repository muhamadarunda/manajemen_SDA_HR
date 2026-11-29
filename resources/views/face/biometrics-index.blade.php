@extends('layouts.app')

@section('title', 'Manajemen Profil Biometrik Wajah')

@section('content')
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Status Pendaftaran Biometrik Karyawan</h2>
        <span class="badge badge-info font-mono">Model Aktif: {{ $activeModelVersion }}</span>
    </div>
    <div class="card-body">
        <div class="alert alert-info">
            Template vektor wajah disimpan terenkripsi dan tidak pernah ditampilkan ke antarmuka pengguna. Halaman ini hanya menampilkan status pendaftaran dan kontrol pencabutan resmi.
        </div>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Karyawan</th>
                        <th>Departemen</th>
                        <th>Model</th>
                        <th>Persetujuan</th>
                        <th>Waktu Daftar</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($profiles as $profile)
                        <tr>
                            <td class="font-mono">{{ $profile->employee?->employee_code }}</td>
                            <td style="font-weight:600;">{{ $profile->employee?->full_name }}</td>
                            <td>{{ $profile->employee?->department?->name }}</td>
                            <td class="font-mono" style="font-size:11px;">{{ $profile->model_version }}</td>
                            <td>{{ $profile->consent_version }} ({{ $profile->consent_accepted_at?->format('d/m/Y') }})</td>
                            <td>{{ $profile->enrolled_at?->format('d M Y H:i') }}</td>
                            <td>
                                @php
                                    $b = match($profile->status) {
                                        'active' => 'badge-success',
                                        'needs_reregistration' => 'badge-warning',
                                        default => 'badge-danger',
                                    };
                                @endphp
                                <span class="badge {{ $b }}">{{ $profile->status }}</span>
                            </td>
                            <td>
                                @if($profile->status === 'active')
                                    <form method="POST" action="{{ route('biometrics.revoke', $profile) }}" class="flex-gap" data-confirm="Cabut profil biometrik karyawan ini? Karyawan harus mendaftar ulang.">
                                        @csrf
                                        <input type="text" name="revocation_reason" class="form-control" style="width:180px;padding:4px 8px;font-size:12px;" placeholder="Alasan pencabutan..." required>
                                        <button type="submit" class="btn btn-danger btn-sm">Cabut</button>
                                    </form>
                                @else
                                    <span class="text-muted" style="font-size:12px;">{{ $profile->revocation_reason ?? '-' }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="empty-state">Belum ada karyawan yang mendaftarkan profil wajah.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $profiles->links() }}
    </div>
</div>
@endsection
