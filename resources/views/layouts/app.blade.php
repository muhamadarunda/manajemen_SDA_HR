<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ $companyName ?? config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('scripts')
</head>
<body>
@php
    $authUser = auth()->user();
    $role = $authUser?->role ?? 'employee';
@endphp

<div class="app-shell">
    <div id="sidebar-backdrop" class="sidebar-backdrop"></div>

    <aside id="app-sidebar" class="sidebar" aria-label="Navigasi Utama">
        <div class="sidebar-brand">
            <span class="sidebar-brand-mark">HR</span>
            <div class="sidebar-brand-text">
                <span class="sidebar-brand-title">{{ $companyName ?? 'Manufacturing HRIS' }}</span>
                <span class="sidebar-brand-sub">Enterprise Operations</span>
            </div>
        </div>

        <nav class="sidebar-nav">
            <div class="nav-section-label">Utama</div>
            @if(Route::has('dashboard'))
                <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                    <span>Dashboard</span>
                </a>
            @endif

            @if($authUser?->employee && Route::has('attendance.index'))
                <div class="nav-section-label">Portal Karyawan</div>
                <a href="{{ route('attendance.index') }}" class="nav-link {{ request()->routeIs('attendance.index') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    <span>Absensi Wajah &amp; GPS</span>
                </a>
                @if(Route::has('face.enrollment'))
                    <a href="{{ route('face.enrollment') }}" class="nav-link {{ request()->routeIs('face.enrollment') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 10h.01M15 10h.01M9.5 15a3.5 3.5 0 0 0 5 0"/><path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2"/></svg>
                        <span>Registrasi Wajah</span>
                    </a>
                @endif
                @if(Route::has('schedules.my'))
                    <a href="{{ route('schedules.my') }}" class="nav-link {{ request()->routeIs('schedules.my') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                        <span>Jadwal Kerja Saya</span>
                    </a>
                @endif
                @if(Route::has('leave.index'))
                    <a href="{{ route('leave.index') }}" class="nav-link {{ request()->routeIs('leave.*') && !request()->routeIs('leave.types.*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                        <span>Cuti &amp; Izin</span>
                    </a>
                @endif
                @if(Route::has('overtime.index'))
                    <a href="{{ route('overtime.index') }}" class="nav-link {{ request()->routeIs('overtime.*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4"/></svg>
                        <span>Lembur</span>
                    </a>
                @endif
                @if(Route::has('payslips.my'))
                    <a href="{{ route('payslips.my') }}" class="nav-link {{ request()->routeIs('payslips.*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                        <span>Slip Gaji Saya</span>
                    </a>
                @endif
                @if(Route::has('employees.show'))
                    <a href="{{ route('employees.show', $authUser->employee) }}" class="nav-link {{ request()->routeIs('employees.show') && request()->route('employee')?->id === $authUser->employee->id ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        <span>Profil Saya</span>
                    </a>
                @endif
            @endif

            @if($authUser?->hasRole('hr_manager', 'hr_staff', 'supervisor'))
                <div class="nav-section-label">Operasional HR &amp; Tim</div>
                @if(Route::has('employees.index'))
                    <a href="{{ route('employees.index') }}" class="nav-link {{ request()->routeIs('employees.index', 'employees.create', 'employees.edit') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        <span>{{ $role === 'supervisor' ? 'Anggota Tim' : 'Data Karyawan' }}</span>
                    </a>
                @endif
                @if(Route::has('attendance.monitor'))
                    <a href="{{ route('attendance.monitor') }}" class="nav-link {{ request()->routeIs('attendance.monitor', 'attendance.correct') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                        <span>Monitoring Absensi</span>
                    </a>
                @endif
                @if(Route::has('schedules.index'))
                    <a href="{{ route('schedules.index') }}" class="nav-link {{ request()->routeIs('schedules.index', 'schedules.create') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                        <span>Jadwal Shift</span>
                    </a>
                @endif
                @if(!$authUser?->employee && Route::has('leave.index'))
                    <a href="{{ route('leave.index') }}" class="nav-link {{ request()->routeIs('leave.*') && !request()->routeIs('leave.types.*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                        <span>Persetujuan Cuti</span>
                    </a>
                @endif
                @if(!$authUser?->employee && Route::has('overtime.index'))
                    <a href="{{ route('overtime.index') }}" class="nav-link {{ request()->routeIs('overtime.*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4"/></svg>
                        <span>Validasi Lembur</span>
                    </a>
                @endif
            @endif

            @if($authUser?->hasRole('hr_manager', 'hr_staff'))
                <div class="nav-section-label">Master Organisasi &amp; Kebijakan</div>
                @if(Route::has('departments.index'))
                    <a href="{{ route('departments.index') }}" class="nav-link {{ request()->routeIs('departments.*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/></svg>
                        <span>Departemen</span>
                    </a>
                @endif
                @if(Route::has('positions.index'))
                    <a href="{{ route('positions.index') }}" class="nav-link {{ request()->routeIs('positions.*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2"/></svg>
                        <span>Jabatan</span>
                    </a>
                @endif
                @if(Route::has('work-locations.index'))
                    <a href="{{ route('work-locations.index') }}" class="nav-link {{ request()->routeIs('work-locations.*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                        <span>Lokasi Kerja &amp; GPS</span>
                    </a>
                @endif
                @if(Route::has('shifts.index'))
                    <a href="{{ route('shifts.index') }}" class="nav-link {{ request()->routeIs('shifts.*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
                        <span>Master Shift</span>
                    </a>
                @endif
                @if(Route::has('holidays.index'))
                    <a href="{{ route('holidays.index') }}" class="nav-link {{ request()->routeIs('holidays.*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M3 10h18"/><path d="M9 16l2 2 4-4"/></svg>
                        <span>Hari Libur</span>
                    </a>
                @endif
                @if(Route::has('leave.types.index'))
                    <a href="{{ route('leave.types.index') }}" class="nav-link {{ request()->routeIs('leave.types.*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 6h16M4 12h16M4 18h10"/></svg>
                        <span>Jenis Cuti</span>
                    </a>
                @endif
            @endif

            @if($authUser?->canAccessBiometrics() && Route::has('biometrics.index'))
                <a href="{{ route('biometrics.index') }}" class="nav-link {{ request()->routeIs('biometrics.*') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04l.054-.09A13.916 13.916 0 008 11a4 4 0 118 0c0 1.017-.07 2.019-.203 3"/></svg>
                    <span>Manajemen Biometrik</span>
                </a>
            @endif

            @if($authUser?->canAccessPayroll())
                <div class="nav-section-label">Payroll</div>
                @if(Route::has('payroll.periods.index'))
                    <a href="{{ route('payroll.periods.index') }}" class="nav-link {{ request()->routeIs('payroll.periods.*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                        <span>Periode Payroll</span>
                    </a>
                @endif
                @if(Route::has('payroll.components.index'))
                    <a href="{{ route('payroll.components.index') }}" class="nav-link {{ request()->routeIs('payroll.components.*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/></svg>
                        <span>Komponen Gaji</span>
                    </a>
                @endif
                @if(Route::has('payroll.compensations.index'))
                    <a href="{{ route('payroll.compensations.index') }}" class="nav-link {{ request()->routeIs('payroll.compensations.*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/></svg>
                        <span>Kompensasi Karyawan</span>
                    </a>
                @endif
            @endif

            @if($authUser?->hasRole('hr_manager', 'hr_staff', 'payroll_officer', 'system_admin') && Route::has('reports.index'))
                <div class="nav-section-label">Laporan &amp; Audit</div>
                <a href="{{ route('reports.index') }}" class="nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 3v18h18"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/></svg>
                    <span>Laporan HR &amp; Payroll</span>
                </a>
            @endif

            @if($authUser?->hasRole('system_admin', 'hr_manager') && Route::has('audit-logs.index'))
                <a href="{{ route('audit-logs.index') }}" class="nav-link {{ request()->routeIs('audit-logs.*') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                    <span>Log Audit Sistem</span>
                </a>
            @endif

            @if($authUser?->hasRole('system_admin'))
                <div class="nav-section-label">Administrasi Sistem</div>
                @if(Route::has('users.index'))
                    <a href="{{ route('users.index') }}" class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4z"/><path d="M4 20c0-3.31 3.58-6 8-6s8 2.69 8 6"/></svg>
                        <span>Pengguna &amp; Hak Akses</span>
                    </a>
                @endif
                @if(Route::has('settings.edit'))
                    <a href="{{ route('settings.edit') }}" class="nav-link {{ request()->routeIs('settings.*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.604.852.997 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                        <span>Pengaturan Sistem</span>
                    </a>
                @endif
            @endif
        </nav>

        <div class="sidebar-footer">
            <div>Asia/Jakarta (WIB)</div>
            <div style="margin-top:2px;color:#64748b;">v2.0 Local Enterprise</div>
        </div>
    </aside>

    <div class="main-area">
        <header class="topbar">
            <div class="topbar-left">
                <button id="mobile-menu-toggle" class="mobile-menu-btn" type="button" aria-label="Menu">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                </button>
                <h1 class="page-heading">@yield('title', 'Dashboard')</h1>
            </div>

            <div class="topbar-right">
                @if(Route::has('notifications.index'))
                    <a href="{{ route('notifications.index') }}" class="icon-btn" title="Notifikasi">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                        @if(($unreadNotificationCount ?? 0) > 0)
                            <span class="icon-btn-dot">{{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}</span>
                        @endif
                    </a>
                @endif

                <a href="{{ route('password.edit') }}" class="icon-btn" title="Ubah Kata Sandi">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                </a>

                <div class="user-pill">
                    <div class="user-meta">
                        <div class="user-name">{{ $authUser?->name }}</div>
                        <div class="user-role">{{ $authUser?->roleLabel() }}</div>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-secondary btn-sm">Keluar</button>
                    </form>
                </div>
            </div>
        </header>

        <main class="content-wrapper">
            @hasSection('breadcrumbs')
                <div class="breadcrumbs">@yield('breadcrumbs')</div>
            @endif

            @if (session('status'))
                <div class="alert alert-success">{{ session('status') }}</div>
            @endif

            @if (session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger">
                    <strong>Terjadi kesalahan validasi:</strong>
                    <ul style="margin:6px 0 0 18px;padding:0;">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
