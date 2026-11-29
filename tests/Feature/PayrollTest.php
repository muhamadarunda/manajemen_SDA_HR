<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\EmployeeSalaryComponent;
use App\Models\EmployeeShiftSchedule;
use App\Models\OvertimeRequest;
use App\Models\PayrollPeriod;
use App\Models\SalaryComponent;
use App\Services\PayrollService;
use App\Services\ShiftSchedulingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\CreatesHrisFixtures;
use Tests\TestCase;

class PayrollTest extends TestCase
{
    use RefreshDatabase, CreatesHrisFixtures;

    public function test_payroll_draft_overtime_deduction_publish_locking_and_snapshot(): void
    {
        $org = $this->seedCoreOrganization();
        [$hrManager] = $this->makeUserWithEmployee('hr_manager', $org, null, 'HRM');
        [$payrollUser] = $this->makeUserWithEmployee('payroll_officer', $org, null, 'PAY');
        [$empUser, $emp] = $this->makeUserWithEmployee('employee', $org, null, 'P01');

        $basic = SalaryComponent::where('code', 'BASIC')->firstOrFail();
        $allow = SalaryComponent::where('code', 'FIXED_ALLOW')->firstOrFail();

        EmployeeSalaryComponent::create([
            'employee_id' => $emp->id,
            'salary_component_id' => $basic->id,
            'amount' => 5000000,
            'effective_from' => '2026-01-01',
            'is_active' => true,
        ]);
        EmployeeSalaryComponent::create([
            'employee_id' => $emp->id,
            'salary_component_id' => $allow->id,
            'amount' => 1000000,
            'effective_from' => '2026-01-01',
            'is_active' => true,
        ]);

        // 1 absent day
        $shiftService = app(ShiftSchedulingService::class);
        $shift = $shiftService->createShift(['code' => 'D1', 'name' => 'Day', 'start_time' => '08:00', 'end_time' => '17:00']);
        $sched = $shiftService->assignSchedule($emp, $shift, '2026-11-05', $org['location']->id, null, $hrManager);
        Attendance::create([
            'employee_id' => $emp->id,
            'schedule_id' => $sched->id,
            'work_date' => '2026-11-05',
            'status' => 'absent',
        ]);

        // 1 validated overtime (120m = 2h -> 50,000) and 1 pending overtime (must be ignored!)
        OvertimeRequest::create([
            'employee_id' => $emp->id,
            'overtime_date' => '2026-11-06',
            'planned_start' => '17:00',
            'planned_end' => '19:00',
            'planned_minutes' => 120,
            'actual_start' => '17:00',
            'actual_end' => '19:00',
            'actual_minutes' => 120,
            'reason' => 'Validated OT',
            'status' => 'validated',
        ]);
        OvertimeRequest::create([
            'employee_id' => $emp->id,
            'overtime_date' => '2026-11-07',
            'planned_start' => '17:00',
            'planned_end' => '20:00',
            'planned_minutes' => 180,
            'reason' => 'Unvalidated OT',
            'status' => 'pending',
        ]);

        $period = PayrollPeriod::create([
            'code' => 'PAY-2026-11',
            'name' => 'November 2026',
            'start_date' => '2026-11-01',
            'end_date' => '2026-11-30',
            'status' => 'draft',
            'overtime_hourly_rate' => 25000,
            'absence_daily_deduction' => 100000,
        ]);

        $service = app(PayrollService::class);
        $service->generateDraft($period, $payrollUser);

        $record = $period->records()->where('employee_id', $emp->id)->firstOrFail();
        $this->assertEquals(5000000.0, $record->basic_salary);
        $this->assertEquals(1000000.0, $record->total_allowances);
        $this->assertEquals(50000.0, $record->overtime_payment);
        $this->assertEquals(6050000.0, $record->gross_salary);
        $this->assertEquals(100000.0, $record->absence_deduction);
        $this->assertEquals(5950000.0, $record->net_salary);

        // Publish & verify lock
        $service->publish($period, $payrollUser);
        $this->assertEquals('published', $period->fresh()->status);

        // Published payroll cannot be adjusted
        try {
            $service->adjustRecord($record->fresh(), 100000, 0, 'Late edit', $payrollUser);
            $this->fail('Expected published payroll adjustment to be rejected.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('status', $e->errors());
        }

        // Updating employee salary after publish preserves historical snapshot
        EmployeeSalaryComponent::where('employee_id', $emp->id)
            ->where('salary_component_id', $basic->id)
            ->update(['amount' => 9999999]);

        $this->assertEquals(5000000.0, $record->fresh()->basic_salary);
        $this->assertEquals(5950000.0, $record->fresh()->net_salary);

        // Employee can view own published payslip
        $this->actingAs($empUser)->get(route('payslips.show', $record))->assertOk();
    }
}
