<?php

namespace Tests\Feature;

use App\Models\CompanyHoliday;
use App\Models\LeaveBalance;
use App\Models\LeaveType;
use App\Services\EmployeeService;
use App\Services\LeaveService;
use App\Services\ShiftSchedulingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\CreatesHrisFixtures;
use Tests\TestCase;

class LeaveManagementTest extends TestCase
{
    use RefreshDatabase, CreatesHrisFixtures;

    public function test_leave_approval_balance_deduction_duplicate_protection_and_cancellation(): void
    {
        $org = $this->seedCoreOrganization();
        [$hrManager] = $this->makeUserWithEmployee('hr_manager', $org, null, 'HRM');
        [$supUser, $supEmp] = $this->makeUserWithEmployee('supervisor', $org, null, 'SUP');
        [, $emp] = $this->makeUserWithEmployee('employee', $org, $supEmp, 'L01');

        app(EmployeeService::class)->initializeAnnualLeaveBalances($emp, 2026);
        $leaveType = LeaveType::where('code', 'ANNUAL')->firstOrFail();

        // Schedule Mon, Tue, Wed (Nov 16, 17, 18) and mark Nov 17 as company holiday -> only 2 working days!
        $shiftService = app(ShiftSchedulingService::class);
        $shift = $shiftService->createShift(['code' => 'M', 'name' => 'Morning', 'start_time' => '07:00', 'end_time' => '15:00']);
        $shiftService->assignSchedule($emp, $shift, '2026-11-16', $org['location']->id, null, $hrManager);
        $shiftService->assignSchedule($emp, $shift, '2026-11-17', $org['location']->id, null, $hrManager);
        $shiftService->assignSchedule($emp, $shift, '2026-11-18', $org['location']->id, null, $hrManager);
        CompanyHoliday::create(['holiday_date' => '2026-11-17', 'name' => 'Holiday', 'is_national' => true]);

        $leaveService = app(LeaveService::class);
        $req = $leaveService->submit($emp, $leaveType, '2026-11-16', '2026-11-19', 'Family trip');

        $this->assertEquals(2.0, $req->total_days);
        $this->assertEquals('pending_supervisor', $req->status);

        // Pending does NOT deduct balance
        $bal = LeaveBalance::where('employee_id', $emp->id)->where('year', 2026)->firstOrFail();
        $this->assertEquals(12.0, $bal->remaining_days);

        // Supervisor approves -> pending_hr (still not deducted)
        $req = $leaveService->supervisorApprove($req, $supUser);
        $this->assertEquals('pending_hr', $req->status);
        $this->assertEquals(12.0, $bal->fresh()->remaining_days);

        // HR approves -> approved + deducted once
        $req = $leaveService->hrApprove($req, $hrManager);
        $this->assertEquals('approved', $req->status);
        $this->assertTrue($req->balance_deducted);
        $this->assertEquals(10.0, $bal->fresh()->remaining_days);

        // Duplicate HR approval rejected
        try {
            $leaveService->hrApprove($req, $hrManager);
            $this->fail('Expected duplicate HR approval to be rejected.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('status', $e->errors());
        }
        $this->assertEquals(10.0, $bal->fresh()->remaining_days);

        // Cancel approved leave by HR Manager -> restores balance
        $req = $leaveService->cancel($req, $hrManager, 'Employee rescheduled');
        $this->assertEquals('cancelled', $req->status);
        $this->assertFalse($req->balance_deducted);
        $this->assertEquals(12.0, $bal->fresh()->remaining_days);
    }

    public function test_rejected_leave_does_not_change_balance(): void
    {
        $org = $this->seedCoreOrganization();
        [$supUser, $supEmp] = $this->makeUserWithEmployee('supervisor', $org, null, 'SUP');
        [, $emp] = $this->makeUserWithEmployee('employee', $org, $supEmp, 'L02');

        app(EmployeeService::class)->initializeAnnualLeaveBalances($emp, 2026);
        $leaveType = LeaveType::where('code', 'ANNUAL')->firstOrFail();

        $leaveService = app(LeaveService::class);
        $req = $leaveService->submit($emp, $leaveType, '2026-11-16', '2026-11-16', 'Personal');
        $req = $leaveService->supervisorReject($req, $supUser, 'Production peak');

        $this->assertEquals('rejected', $req->status);
        $bal = LeaveBalance::where('employee_id', $emp->id)->where('year', 2026)->firstOrFail();
        $this->assertEquals(12.0, $bal->remaining_days);
    }
}
