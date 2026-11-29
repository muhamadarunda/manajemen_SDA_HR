<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Department;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\PayrollPeriod;
use App\Models\PayrollRecord;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    private const TYPES = [
        'employee' => 'Laporan Karyawan',
        'attendance' => 'Laporan Kehadiran',
        'late' => 'Laporan Keterlambatan',
        'absence' => 'Laporan Ketidakhadiran (Alpa)',
        'leave' => 'Laporan Cuti & Izin',
        'overtime' => 'Laporan Lembur',
        'payroll' => 'Laporan Payroll',
    ];

    public function index(Request $request): View
    {
        $user = $request->user();
        $allowedTypes = $this->allowedTypesFor($user);

        $type = $request->input('type');
        if (! $type || ! array_key_exists($type, $allowedTypes)) {
            $type = array_key_first($allowedTypes);
        }

        $query = $this->buildQuery($type, $request);
        $records = $query->paginate(20)->withQueryString();

        return view('reports.index', [
            'allowedTypes' => $allowedTypes,
            'type' => $type,
            'records' => $records,
            'departments' => Department::query()->orderBy('name')->get(),
            'employees' => Employee::query()->orderBy('employee_code')->get(['id', 'employee_code', 'full_name']),
            'payrollPeriods' => $user->canAccessPayroll()
                ? PayrollPeriod::query()->orderByDesc('start_date')->get(['id', 'code', 'name'])
                : collect(),
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $user = $request->user();
        $allowedTypes = $this->allowedTypesFor($user);
        $type = $request->input('type');

        if (! $type || ! array_key_exists($type, $allowedTypes)) {
            abort(403, 'Anda tidak berwenang mengekspor jenis laporan ini.');
        }

        $rows = $this->buildQuery($type, $request)->get();
        $filename = "report_{$type}_".now()->format('Ymd_His').'.csv';

        return response()->streamDownload(function () use ($type, $rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $this->csvHeaders($type));
            foreach ($rows as $row) {
                fputcsv($out, $this->csvRow($type, $row));
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function allowedTypesFor($user): array
    {
        $types = [];
        if ($user->hasRole('hr_manager', 'hr_staff', 'system_admin')) {
            $types['employee'] = self::TYPES['employee'];
        }
        if ($user->hasRole('hr_manager', 'hr_staff')) {
            $types['attendance'] = self::TYPES['attendance'];
            $types['late'] = self::TYPES['late'];
            $types['absence'] = self::TYPES['absence'];
            $types['leave'] = self::TYPES['leave'];
            $types['overtime'] = self::TYPES['overtime'];
        }
        if ($user->canAccessPayroll()) {
            $types['payroll'] = self::TYPES['payroll'];
        }

        return $types;
    }

    private function buildQuery(string $type, Request $request): Builder
    {
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        $departmentId = $request->input('department_id');
        $employeeId = $request->input('employee_id');
        $status = $request->input('status');

        return match ($type) {
            'employee' => Employee::query()
                ->with(['department', 'position', 'workLocation'])
                ->when($departmentId, fn ($q) => $q->where('department_id', $departmentId))
                ->when($employeeId, fn ($q) => $q->where('id', $employeeId))
                ->when($status, fn ($q) => $q->where('employment_status', $status))
                ->orderBy('employee_code'),

            'attendance', 'late', 'absence' => Attendance::query()
                ->with(['employee.department', 'schedule.shift'])
                ->when($type === 'late', fn ($q) => $q->where('status', 'late'))
                ->when($type === 'absence', fn ($q) => $q->where('status', 'absent'))
                ->when($type === 'attendance' && $status, fn ($q) => $q->where('status', $status))
                ->when($dateFrom, fn ($q) => $q->whereDate('work_date', '>=', $dateFrom))
                ->when($dateTo, fn ($q) => $q->whereDate('work_date', '<=', $dateTo))
                ->when($employeeId, fn ($q) => $q->where('employee_id', $employeeId))
                ->when($departmentId, fn ($q) => $q->whereHas('employee', fn ($eq) => $eq->where('department_id', $departmentId)))
                ->orderByDesc('work_date'),

            'leave' => LeaveRequest::query()
                ->with(['employee.department', 'leaveType'])
                ->when($dateFrom, fn ($q) => $q->whereDate('start_date', '>=', $dateFrom))
                ->when($dateTo, fn ($q) => $q->whereDate('end_date', '<=', $dateTo))
                ->when($employeeId, fn ($q) => $q->where('employee_id', $employeeId))
                ->when($departmentId, fn ($q) => $q->whereHas('employee', fn ($eq) => $eq->where('department_id', $departmentId)))
                ->when($status, fn ($q) => $q->where('status', $status))
                ->orderByDesc('start_date'),

            'overtime' => OvertimeRequest::query()
                ->with(['employee.department'])
                ->when($dateFrom, fn ($q) => $q->whereDate('overtime_date', '>=', $dateFrom))
                ->when($dateTo, fn ($q) => $q->whereDate('overtime_date', '<=', $dateTo))
                ->when($employeeId, fn ($q) => $q->where('employee_id', $employeeId))
                ->when($departmentId, fn ($q) => $q->whereHas('employee', fn ($eq) => $eq->where('department_id', $departmentId)))
                ->when($status, fn ($q) => $q->where('status', $status))
                ->orderByDesc('overtime_date'),

            'payroll' => PayrollRecord::query()
                ->with(['period', 'employee'])
                ->when($request->input('payroll_period_id'), fn ($q, $pid) => $q->where('payroll_period_id', $pid))
                ->when($employeeId, fn ($q) => $q->where('employee_id', $employeeId))
                ->when($departmentId, fn ($q) => $q->whereHas('employee', fn ($eq) => $eq->where('department_id', $departmentId)))
                ->when($status, fn ($q) => $q->whereHas('period', fn ($pq) => $pq->where('status', $status)))
                ->orderByDesc('payroll_period_id')
                ->orderBy('employee_code_snapshot'),

            default => Employee::query()->whereRaw('1 = 0'),
        };
    }

    private function csvHeaders(string $type): array
    {
        return match ($type) {
            'employee' => ['Employee Code', 'Full Name', 'Email', 'Department', 'Position', 'Type', 'Status', 'Join Date', 'Active'],
            'attendance', 'late', 'absence' => ['Work Date', 'Employee Code', 'Full Name', 'Department', 'Shift', 'Check-In', 'Check-Out', 'Late Minutes', 'Duration Minutes', 'Status'],
            'leave' => ['Employee Code', 'Full Name', 'Department', 'Leave Type', 'Start Date', 'End Date', 'Total Days', 'Status'],
            'overtime' => ['Date', 'Employee Code', 'Full Name', 'Department', 'Planned Minutes', 'Actual Minutes', 'Status'],
            'payroll' => ['Period', 'Period Status', 'Employee Code', 'Full Name', 'Department', 'Basic Salary', 'Allowances', 'Overtime', 'Gross Salary', 'Total Deductions', 'Net Salary'],
            default => [],
        };
    }

    private function csvRow(string $type, mixed $row): array
    {
        return match ($type) {
            'employee' => [
                $row->employee_code,
                $row->full_name,
                $row->email,
                $row->department?->name,
                $row->position?->title,
                $row->employment_type,
                $row->employment_status,
                $row->join_date?->toDateString(),
                $row->is_active ? 'Yes' : 'No',
            ],
            'attendance', 'late', 'absence' => [
                $row->work_date?->toDateString(),
                $row->employee?->employee_code,
                $row->employee?->full_name,
                $row->employee?->department?->name,
                $row->schedule?->shift?->code,
                $row->check_in_at?->format('Y-m-d H:i:s'),
                $row->check_out_at?->format('Y-m-d H:i:s'),
                $row->late_minutes,
                $row->work_duration_minutes,
                $row->status,
            ],
            'leave' => [
                $row->employee?->employee_code,
                $row->employee?->full_name,
                $row->employee?->department?->name,
                $row->leaveType?->name,
                $row->start_date?->toDateString(),
                $row->end_date?->toDateString(),
                $row->total_days,
                $row->status,
            ],
            'overtime' => [
                $row->overtime_date?->toDateString(),
                $row->employee?->employee_code,
                $row->employee?->full_name,
                $row->employee?->department?->name,
                $row->planned_minutes,
                $row->actual_minutes,
                $row->status,
            ],
            'payroll' => [
                $row->period?->code,
                $row->period?->status,
                $row->employee_code_snapshot,
                $row->employee_name_snapshot,
                $row->department_name_snapshot,
                $row->basic_salary,
                $row->total_allowances,
                $row->overtime_payment,
                $row->gross_salary,
                $row->total_deductions,
                $row->net_salary,
            ],
            default => [],
        };
    }
}
