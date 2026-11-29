<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\CompanyHolidayController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\EmployeeCompensationController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\FaceEnrollmentController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\LeaveTypeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OvertimeController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\PositionController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SalaryComponentController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\ShiftController;
use App\Http\Controllers\SystemSettingController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WorkLocationController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? redirect()->route('dashboard') : redirect()->route('login'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});

Route::middleware(['auth', 'active.user'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/password', [PasswordController::class, 'update'])->name('password.update');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    // Employee Self-Service: Face Enrollment, Attendance, Schedules, Payslips
    Route::get('/face-enrollment', [FaceEnrollmentController::class, 'show'])->name('face.enrollment');
    Route::post('/face-enrollment', [FaceEnrollmentController::class, 'store'])->name('face.enrollment.store');

    Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
    Route::post('/attendance/challenge', [AttendanceController::class, 'issueChallenge'])->name('attendance.challenge');
    Route::post('/attendance/check-in', [AttendanceController::class, 'checkIn'])->name('attendance.check-in');
    Route::post('/attendance/check-out', [AttendanceController::class, 'checkOut'])->name('attendance.check-out');

    Route::get('/my-schedules', [ScheduleController::class, 'mySchedules'])->name('schedules.my');
    Route::get('/my-payslips', [PayrollController::class, 'myPayslips'])->name('payslips.my');
    Route::get('/payslips/{record}', [PayrollController::class, 'showPayslip'])->name('payslips.show');

    // Employees (authorization enforced in EmployeePolicy)
    Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
    Route::get('/employees/create', [EmployeeController::class, 'create'])->name('employees.create');
    Route::post('/employees', [EmployeeController::class, 'store'])->name('employees.store');
    Route::get('/employees/{employee}', [EmployeeController::class, 'show'])->name('employees.show');
    Route::get('/employees/{employee}/edit', [EmployeeController::class, 'edit'])->name('employees.edit');
    Route::put('/employees/{employee}', [EmployeeController::class, 'update'])->name('employees.update');
    Route::post('/employees/{employee}/deactivate', [EmployeeController::class, 'deactivate'])->name('employees.deactivate');

    // Leave & Overtime (all authenticated employees + supervisors + HR)
    Route::get('/leave', [LeaveController::class, 'index'])->name('leave.index');
    Route::post('/leave', [LeaveController::class, 'store'])->name('leave.store');
    Route::get('/leave/{leaveRequest}/document', [LeaveController::class, 'downloadDocument'])->name('leave.document');
    Route::post('/leave/{leaveRequest}/supervisor-approve', [LeaveController::class, 'supervisorApprove'])->name('leave.supervisor.approve');
    Route::post('/leave/{leaveRequest}/supervisor-reject', [LeaveController::class, 'supervisorReject'])->name('leave.supervisor.reject');
    Route::post('/leave/{leaveRequest}/hr-approve', [LeaveController::class, 'hrApprove'])->name('leave.hr.approve');
    Route::post('/leave/{leaveRequest}/hr-reject', [LeaveController::class, 'hrReject'])->name('leave.hr.reject');
    Route::post('/leave/{leaveRequest}/cancel', [LeaveController::class, 'cancel'])->name('leave.cancel');

    Route::get('/overtime', [OvertimeController::class, 'index'])->name('overtime.index');
    Route::post('/overtime', [OvertimeController::class, 'store'])->name('overtime.store');
    Route::post('/overtime/{overtimeRequest}/supervisor-approve', [OvertimeController::class, 'supervisorApprove'])->name('overtime.supervisor.approve');
    Route::post('/overtime/{overtimeRequest}/supervisor-reject', [OvertimeController::class, 'supervisorReject'])->name('overtime.supervisor.reject');
    Route::post('/overtime/{overtimeRequest}/hr-validate', [OvertimeController::class, 'hrValidate'])->name('overtime.hr.validate');

    // Operational Monitoring (HR & Supervisor)
    Route::middleware('role:hr_manager,hr_staff,supervisor')->group(function () {
        Route::get('/attendance-monitor', [AttendanceController::class, 'monitor'])->name('attendance.monitor');
        Route::get('/schedules', [ScheduleController::class, 'index'])->name('schedules.index');
    });

    // HR Master & Operational Control
    Route::middleware('role:hr_manager,hr_staff')->group(function () {
        Route::get('/departments', [DepartmentController::class, 'index'])->name('departments.index');
        Route::post('/departments', [DepartmentController::class, 'store'])->name('departments.store');
        Route::put('/departments/{department}', [DepartmentController::class, 'update'])->name('departments.update');

        Route::get('/positions', [PositionController::class, 'index'])->name('positions.index');
        Route::post('/positions', [PositionController::class, 'store'])->name('positions.store');
        Route::put('/positions/{position}', [PositionController::class, 'update'])->name('positions.update');

        Route::get('/work-locations', [WorkLocationController::class, 'index'])->name('work-locations.index');
        Route::post('/work-locations', [WorkLocationController::class, 'store'])->name('work-locations.store');
        Route::get('/work-locations/{workLocation}/edit', [WorkLocationController::class, 'edit'])->name('work-locations.edit');
        Route::put('/work-locations/{workLocation}', [WorkLocationController::class, 'update'])->name('work-locations.update');

        Route::get('/holidays', [CompanyHolidayController::class, 'index'])->name('holidays.index');
        Route::post('/holidays', [CompanyHolidayController::class, 'store'])->name('holidays.store');
        Route::delete('/holidays/{holiday}', [CompanyHolidayController::class, 'destroy'])->name('holidays.destroy');

        Route::get('/shifts', [ShiftController::class, 'index'])->name('shifts.index');
        Route::post('/shifts', [ShiftController::class, 'store'])->name('shifts.store');
        Route::put('/shifts/{shift}', [ShiftController::class, 'update'])->name('shifts.update');

        Route::post('/schedules', [ScheduleController::class, 'store'])->name('schedules.store');
        Route::delete('/schedules/{schedule}', [ScheduleController::class, 'destroy'])->name('schedules.destroy');

        Route::get('/attendance/{attendance}/correct', [AttendanceController::class, 'editCorrection'])->name('attendance.correct');
        Route::put('/attendance/{attendance}/correct', [AttendanceController::class, 'updateCorrection'])->name('attendance.correct.update');

        Route::get('/leave-types', [LeaveTypeController::class, 'index'])->name('leave.types.index');
        Route::post('/leave-types', [LeaveTypeController::class, 'store'])->name('leave.types.store');
        Route::put('/leave-types/{leaveType}', [LeaveTypeController::class, 'update'])->name('leave.types.update');
    });

    // Biometric Management (HR Manager or explicitly authorized user)
    Route::middleware('sensitive:biometrics')->group(function () {
        Route::get('/biometrics', [FaceEnrollmentController::class, 'biometricsIndex'])->name('biometrics.index');
        Route::post('/biometrics/{faceProfile}/revoke', [FaceEnrollmentController::class, 'revoke'])->name('biometrics.revoke');
    });

    // Payroll Management (Payroll Officer or explicitly authorized user)
    Route::middleware('sensitive:payroll')->prefix('payroll')->name('payroll.')->group(function () {
        Route::get('/components', [SalaryComponentController::class, 'index'])->name('components.index');
        Route::post('/components', [SalaryComponentController::class, 'store'])->name('components.store');
        Route::put('/components/{salaryComponent}', [SalaryComponentController::class, 'update'])->name('components.update');

        Route::get('/compensations', [EmployeeCompensationController::class, 'index'])->name('compensations.index');
        Route::put('/compensations/{employee}', [EmployeeCompensationController::class, 'update'])->name('compensations.update');

        Route::get('/periods', [PayrollController::class, 'index'])->name('periods.index');
        Route::post('/periods', [PayrollController::class, 'store'])->name('periods.store');
        Route::get('/periods/{period}', [PayrollController::class, 'show'])->name('periods.show');
        Route::post('/periods/{period}/generate', [PayrollController::class, 'generate'])->name('periods.generate');
        Route::post('/periods/{period}/publish', [PayrollController::class, 'publish'])->name('periods.publish');
        Route::put('/records/{record}/adjust', [PayrollController::class, 'adjustRecord'])->name('records.adjust');
    });

    // Reports
    Route::middleware('role:hr_manager,hr_staff,payroll_officer,system_admin')->group(function () {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export', [ReportController::class, 'exportCsv'])->name('reports.export');
    });

    // Audit Logs (Read-only for System Admin & HR Manager)
    Route::middleware('role:system_admin,hr_manager')->group(function () {
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
    });

    // System Admin Only
    Route::middleware('role:system_admin')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');

        Route::get('/settings', [SystemSettingController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [SystemSettingController::class, 'update'])->name('settings.update');
    });
});
