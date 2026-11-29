<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\OvertimeRequest;
use App\Models\PayrollPeriod;
use App\Models\PayrollRecord;
use App\Models\PayrollRecordItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PayrollService
{
    public function __construct(
        private AuditLogService $auditLog,
        private NotificationService $notifications
    ) {
    }

    public function generateDraft(PayrollPeriod $period, User $actor): int
    {
        if ($period->isPublished()) {
            throw ValidationException::withMessages([
                'status' => 'Periode payroll yang sudah dipublikasikan tidak dapat digenerate ulang.',
            ]);
        }

        return DB::transaction(function () use ($period, $actor) {
            // Remove existing draft records before regenerating
            $period->records()->delete();

            $employees = Employee::query()
                ->with([
                    'department',
                    'position',
                    'salaryComponents' => fn ($q) => $q->where('is_active', true)->with('salaryComponent'),
                ])
                ->where('is_active', true)
                ->orderBy('employee_code')
                ->get();

            $startDate = $period->start_date->toDateString();
            $endDate = $period->end_date->toDateString();

            $attendanceStats = Attendance::query()
                ->selectRaw("
                    employee_id,
                    SUM(CASE WHEN status IN ('present', 'late') THEN 1 ELSE 0 END) as present_days,
                    SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_days,
                    SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_days,
                    SUM(CASE WHEN status IN ('on_leave', 'permission') THEN 1 ELSE 0 END) as leave_days
                ")
                ->whereBetween('work_date', [$startDate, $endDate])
                ->groupBy('employee_id')
                ->get()
                ->keyBy('employee_id');

            // Strictly retrieve ONLY HR-validated overtime records not yet bound to another published payroll
            $validatedOvertime = OvertimeRequest::query()
                ->selectRaw('employee_id, SUM(COALESCE(actual_minutes, 0)) as total_minutes')
                ->where('status', 'validated')
                ->whereNull('payroll_period_id')
                ->whereBetween('overtime_date', [$startDate, $endDate])
                ->groupBy('employee_id')
                ->pluck('total_minutes', 'employee_id');

            $count = 0;

            foreach ($employees as $employee) {
                $stats = $attendanceStats->get($employee->id);
                $presentDays = (int) ($stats->present_days ?? 0);
                $lateDays = (int) ($stats->late_days ?? 0);
                $absentDays = (int) ($stats->absent_days ?? 0);
                $leaveDays = (int) ($stats->leave_days ?? 0);
                $overtimeMinutes = (int) ($validatedOvertime->get($employee->id) ?? 0);

                $basicSalary = 0.0;
                $totalAllowances = 0.0;
                $otherIncome = 0.0;
                $otherDeduction = 0.0;
                $itemSnapshots = [];

                foreach ($employee->salaryComponents as $esc) {
                    $comp = $esc->salaryComponent;
                    if (! $comp || ! $comp->is_active) {
                        continue;
                    }

                    $amount = (float) $esc->amount;
                    $itemSnapshots[] = [
                        'salary_component_id' => $comp->id,
                        'component_code' => $comp->code,
                        'component_name' => $comp->name,
                        'type' => $comp->type,
                        'amount' => $amount,
                        'notes' => null,
                    ];

                    if ($comp->type === 'income') {
                        if ($comp->code === 'BASIC') {
                            $basicSalary += $amount;
                        } elseif ($comp->code === 'OTHER_INC') {
                            $otherIncome += $amount;
                        } else {
                            $totalAllowances += $amount;
                        }
                    } else {
                        $otherDeduction += $amount;
                    }
                }

                $overtimePayment = round(($overtimeMinutes / 60.0) * (float) $period->overtime_hourly_rate, 2);
                if ($overtimePayment > 0) {
                    $itemSnapshots[] = [
                        'salary_component_id' => null,
                        'component_code' => 'OVERTIME',
                        'component_name' => 'Pembayaran Lembur Tervalidasi',
                        'type' => 'income',
                        'amount' => $overtimePayment,
                        'notes' => "{$overtimeMinutes} menit tervalidasi",
                    ];
                }

                $absenceDeduction = round($absentDays * (float) $period->absence_daily_deduction, 2);
                if ($absenceDeduction > 0) {
                    $itemSnapshots[] = [
                        'salary_component_id' => null,
                        'component_code' => 'ABSENCE_DED',
                        'component_name' => 'Potongan Ketidakhadiran (Alpa)',
                        'type' => 'deduction',
                        'amount' => $absenceDeduction,
                        'notes' => "{$absentDays} hari alpa",
                    ];
                }

                $grossSalary = round($basicSalary + $totalAllowances + $overtimePayment + $otherIncome, 2);
                $totalDeductions = round($absenceDeduction + $otherDeduction, 2);
                $netSalary = round(max(0, $grossSalary - $totalDeductions), 2);

                $record = PayrollRecord::create([
                    'payroll_period_id' => $period->id,
                    'employee_id' => $employee->id,
                    'employee_code_snapshot' => $employee->employee_code,
                    'employee_name_snapshot' => $employee->full_name,
                    'department_name_snapshot' => $employee->department?->name ?? '-',
                    'position_title_snapshot' => $employee->position?->title ?? '-',
                    'bank_name_snapshot' => $employee->bank_name,
                    'bank_account_snapshot' => $employee->bank_account_number,
                    'present_days' => $presentDays,
                    'late_days' => $lateDays,
                    'absent_days' => $absentDays,
                    'leave_days' => $leaveDays,
                    'overtime_minutes' => $overtimeMinutes,
                    'basic_salary' => $basicSalary,
                    'total_allowances' => $totalAllowances,
                    'overtime_payment' => $overtimePayment,
                    'other_income' => $otherIncome,
                    'gross_salary' => $grossSalary,
                    'absence_deduction' => $absenceDeduction,
                    'other_deduction' => $otherDeduction,
                    'total_deductions' => $totalDeductions,
                    'net_salary' => $netSalary,
                ]);

                foreach ($itemSnapshots as $item) {
                    $record->items()->create($item);
                }

                $count++;
            }

            $period->update([
                'generated_by' => $actor->id,
                'generated_at' => now(),
            ]);

            $this->auditLog->log(
                'payroll_draft_generated',
                'PayrollPeriod',
                $period->id,
                "Generated payroll draft for {$period->code} ({$count} employees).",
                $actor->id
            );

            return $count;
        });
    }

    public function adjustRecord(
        PayrollRecord $record,
        float $otherIncome,
        float $otherDeduction,
        string $reason,
        User $actor
    ): PayrollRecord {
        $record->loadMissing('period');

        if ($record->period->isPublished()) {
            throw ValidationException::withMessages([
                'status' => 'Payroll yang sudah dipublikasikan terkunci dan tidak dapat diubah.',
            ]);
        }

        return DB::transaction(function () use ($record, $otherIncome, $otherDeduction, $reason, $actor) {
            $gross = round(
                (float) $record->basic_salary
                + (float) $record->total_allowances
                + (float) $record->overtime_payment
                + $otherIncome,
                2
            );
            $totalDeductions = round((float) $record->absence_deduction + $otherDeduction, 2);
            $net = round(max(0, $gross - $totalDeductions), 2);

            $record->update([
                'other_income' => $otherIncome,
                'other_deduction' => $otherDeduction,
                'gross_salary' => $gross,
                'total_deductions' => $totalDeductions,
                'net_salary' => $net,
                'adjustment_reason' => $reason,
                'adjusted_by' => $actor->id,
                'adjusted_at' => now(),
            ]);

            $this->auditLog->log(
                'payroll_adjusted',
                'PayrollRecord',
                $record->id,
                "Adjusted payroll record #{$record->id} ({$record->employee_code_snapshot}): other_income={$otherIncome}, other_deduction={$otherDeduction}. Reason: {$reason}",
                $actor->id
            );

            return $record->fresh();
        });
    }

    public function publish(PayrollPeriod $period, User $actor): PayrollPeriod
    {
        if ($period->isPublished()) {
            throw ValidationException::withMessages([
                'status' => 'Periode payroll ini sudah dipublikasikan sebelumnya.',
            ]);
        }

        if (! $period->records()->exists()) {
            throw ValidationException::withMessages([
                'records' => 'Generate draft payroll terlebih dahulu sebelum mempublikasikan.',
            ]);
        }

        return DB::transaction(function () use ($period, $actor) {
            $locked = PayrollPeriod::query()->lockForUpdate()->findOrFail($period->id);

            $employeeIds = $locked->records()->pluck('employee_id');

            OvertimeRequest::query()
                ->where('status', 'validated')
                ->whereNull('payroll_period_id')
                ->whereIn('employee_id', $employeeIds)
                ->whereBetween('overtime_date', [
                    $locked->start_date->toDateString(),
                    $locked->end_date->toDateString(),
                ])
                ->update([
                    'status' => 'completed',
                    'payroll_period_id' => $locked->id,
                ]);

            $locked->update([
                'status' => 'published',
                'published_by' => $actor->id,
                'published_at' => now(),
            ]);

            $this->auditLog->log(
                'payroll_published',
                'PayrollPeriod',
                $locked->id,
                "Published payroll period {$locked->code} ({$locked->name}).",
                $actor->id
            );

            $userIds = Employee::query()
                ->whereIn('id', $employeeIds)
                ->whereNotNull('user_id')
                ->pluck('user_id');

            $this->notifications->notifyUsers(
                $userIds,
                'payroll_published',
                'Slip Gaji Tersedia',
                "Payroll periode {$locked->name} telah dipublikasikan. Silakan periksa slip gaji Anda.",
                route('payslips.my')
            );

            return $locked->fresh();
        });
    }
}
