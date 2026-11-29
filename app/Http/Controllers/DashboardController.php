<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Employee;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\PayrollPeriod;
use App\Models\PayrollRecord;
use App\Models\User;
use App\Models\WorkLocation;
use App\Services\AttendanceService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private AttendanceService $attendanceService)
    {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $today = now()->toDateString();

        return match ($user->role) {
            'hr_manager', 'hr_staff' => $this->hrDashboard($user, $today),
            'supervisor' => $this->supervisorDashboard($user, $today),
            'payroll_officer' => $this->payrollDashboard($user),
            'system_admin' => $this->adminDashboard($user),
            default => $this->employeeDashboard($user, $today),
        };
    }

    private function hrDashboard(User $user, string $today): View
    {
        $totalEmployees = Employee::query()->count();
        $activeEmployees = Employee::query()->where('is_active', true)->count();
        $newEmployees = Employee::query()
            ->whereBetween('join_date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
            ->count();

        $todayAttCounts = Attendance::query()
            ->selectRaw('status, COUNT(*) as total')
            ->whereDate('work_date', $today)
            ->groupBy('status')
            ->pluck('total', 'status');

        $employeesOnLeaveToday = LeaveRequest::query()
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->count();

        $pendingLeaves = LeaveRequest::query()
            ->whereIn('status', ['pending_supervisor', 'pending_hr'])
            ->count();

        $pendingOvertimes = OvertimeRequest::query()
            ->whereIn('status', ['pending', 'awaiting_validation', 'approved'])
            ->count();

        $departmentDistribution = Department::query()
            ->withCount(['employees' => fn ($q) => $q->where('is_active', true)])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $recentAttendances = Attendance::query()
            ->with(['employee.department', 'schedule.shift'])
            ->whereDate('work_date', $today)
            ->latest('check_in_at')
            ->limit(10)
            ->get();

        return view('dashboards.hr', [
            'user' => $user,
            'totalEmployees' => $totalEmployees,
            'activeEmployees' => $activeEmployees,
            'newEmployees' => $newEmployees,
            'presentToday' => (int) ($todayAttCounts['present'] ?? 0),
            'lateToday' => (int) ($todayAttCounts['late'] ?? 0),
            'absentToday' => (int) ($todayAttCounts['absent'] ?? 0),
            'employeesOnLeave' => max($employeesOnLeaveToday, (int) ($todayAttCounts['on_leave'] ?? 0)),
            'pendingLeaves' => $pendingLeaves,
            'pendingOvertimes' => $pendingOvertimes,
            'todayAttCounts' => $todayAttCounts,
            'departmentDistribution' => $departmentDistribution,
            'recentAttendances' => $recentAttendances,
        ]);
    }

    private function supervisorDashboard(User $user, string $today): View
    {
        $supervisorEmployeeId = $user->employee?->id ?? -1;
        $teamIds = Employee::query()
            ->where('supervisor_id', $supervisorEmployeeId)
            ->where('is_active', true)
            ->pluck('id');

        $teamSize = $teamIds->count();

        $teamAttCounts = Attendance::query()
            ->selectRaw('status, COUNT(*) as total')
            ->whereIn('employee_id', $teamIds)
            ->whereDate('work_date', $today)
            ->groupBy('status')
            ->pluck('total', 'status');

        $leavesAwaitingApproval = LeaveRequest::query()
            ->whereIn('employee_id', $teamIds)
            ->where('status', 'pending_supervisor')
            ->count();

        $overtimesAwaitingApproval = OvertimeRequest::query()
            ->whereIn('employee_id', $teamIds)
            ->where('status', 'pending')
            ->count();

        $teamAttendances = Attendance::query()
            ->with(['employee.position', 'schedule.shift'])
            ->whereIn('employee_id', $teamIds)
            ->whereDate('work_date', $today)
            ->orderByDesc('check_in_at')
            ->limit(12)
            ->get();

        return view('dashboards.supervisor', [
            'user' => $user,
            'teamSize' => $teamSize,
            'presentToday' => (int) ($teamAttCounts['present'] ?? 0),
            'lateToday' => (int) ($teamAttCounts['late'] ?? 0),
            'absentToday' => (int) ($teamAttCounts['absent'] ?? 0),
            'leavesAwaitingApproval' => $leavesAwaitingApproval,
            'overtimesAwaitingApproval' => $overtimesAwaitingApproval,
            'teamAttCounts' => $teamAttCounts,
            'teamAttendances' => $teamAttendances,
        ]);
    }

    private function payrollDashboard(User $user): View
    {
        $currentPeriod = PayrollPeriod::query()->orderByDesc('start_date')->first();

        $summary = $currentPeriod
            ? $currentPeriod->records()
                ->selectRaw('COUNT(*) as emp_count, COALESCE(SUM(gross_salary), 0) as total_gross, COALESCE(SUM(total_deductions), 0) as total_deductions, COALESCE(SUM(net_salary), 0) as total_net')
                ->first()
            : null;

        $recentPeriods = PayrollPeriod::query()
            ->withCount('records')
            ->withSum('records', 'net_salary')
            ->orderByDesc('start_date')
            ->limit(6)
            ->get();

        return view('dashboards.payroll', [
            'user' => $user,
            'currentPeriod' => $currentPeriod,
            'summary' => $summary,
            'recentPeriods' => $recentPeriods,
        ]);
    }

    private function adminDashboard(User $user): View
    {
        $totalUsers = User::query()->count();
        $activeUsers = User::query()->where('is_active', true)->count();
        $configuredLocations = WorkLocation::query()->where('is_configured', true)->where('is_active', true)->count();
        $totalLocations = WorkLocation::query()->where('is_active', true)->count();
        $recentLogs = AuditLog::query()->with('actor')->latest('created_at')->limit(12)->get();

        return view('dashboards.admin', compact(
            'user',
            'totalUsers',
            'activeUsers',
            'configuredLocations',
            'totalLocations',
            'recentLogs'
        ));
    }

    private function employeeDashboard(User $user, string $today): View
    {
        $employee = $user->employee?->load(['department', 'position', 'workLocation', 'faceProfile']);
        $todaySchedule = $employee ? $this->attendanceService->findCurrentSchedule($employee) : null;
        $todayAttendance = $todaySchedule?->attendance;

        $leaveBalances = $employee
            ? LeaveBalance::query()->with('leaveType')->where('employee_id', $employee->id)->where('year', (int) now()->year)->get()
            : collect();

        $recentLeaves = $employee
            ? LeaveRequest::query()->with('leaveType')->where('employee_id', $employee->id)->latest('created_at')->limit(5)->get()
            : collect();

        $recentOvertimes = $employee
            ? OvertimeRequest::query()->where('employee_id', $employee->id)->latest('overtime_date')->limit(5)->get()
            : collect();

        $latestPayslip = $employee
            ? PayrollRecord::query()
                ->with('period')
                ->where('employee_id', $employee->id)
                ->whereHas('period', fn ($q) => $q->where('status', 'published'))
                ->latest('id')
                ->first()
            : null;

        $recentNotifications = AppNotification::query()
            ->where('user_id', $user->id)
            ->latest('created_at')
            ->limit(5)
            ->get();

        return view('dashboards.employee', compact(
            'user',
            'employee',
            'todaySchedule',
            'todayAttendance',
            'leaveBalances',
            'recentLeaves',
            'recentOvertimes',
            'latestPayslip',
            'recentNotifications'
        ));
    }
}
