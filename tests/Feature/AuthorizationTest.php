<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\PayrollPeriod;
use App\Models\PayrollRecord;
use App\Services\FaceRecognitionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\CreatesHrisFixtures;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase, CreatesHrisFixtures;

    public function test_employee_cannot_view_another_employee_profile_or_payslip(): void
    {
        $org = $this->seedCoreOrganization();
        [$userA, $empA] = $this->makeUserWithEmployee('employee', $org, null, 'A01');
        [$userB, $empB] = $this->makeUserWithEmployee('employee', $org, null, 'B02');

        $this->actingAs($userA)
            ->get(route('employees.show', $empB))
            ->assertStatus(403);

        $period = PayrollPeriod::create([
            'code' => 'PAY-TEST',
            'name' => 'Payroll Test',
            'start_date' => '2026-10-01',
            'end_date' => '2026-10-31',
            'status' => 'published',
        ]);

        $recordB = PayrollRecord::create([
            'payroll_period_id' => $period->id,
            'employee_id' => $empB->id,
            'employee_code_snapshot' => $empB->employee_code,
            'employee_name_snapshot' => $empB->full_name,
            'department_name_snapshot' => 'Production',
            'position_title_snapshot' => 'Operator',
            'net_salary' => 5000000,
        ]);

        $this->actingAs($userA)
            ->get(route('payslips.show', $recordB))
            ->assertStatus(403);
    }

    public function test_supervisor_cannot_view_unrelated_employee(): void
    {
        $org = $this->seedCoreOrganization();
        [$supUser, $supEmp] = $this->makeUserWithEmployee('supervisor', $org, null, 'SUP1');
        [, $subordinate] = $this->makeUserWithEmployee('employee', $org, $supEmp, 'SUB1');
        [, $unrelated] = $this->makeUserWithEmployee('employee', $org, null, 'UNR1');

        $this->actingAs($supUser)->get(route('employees.show', $subordinate))->assertOk();
        $this->actingAs($supUser)->get(route('employees.show', $unrelated))->assertStatus(403);
    }

    public function test_unauthorized_users_cannot_publish_payroll_or_revoke_biometrics(): void
    {
        $org = $this->seedCoreOrganization();
        [$hrStaff] = $this->makeUserWithEmployee('hr_staff', $org, null, 'HRS1');
        [$adminUser] = $this->makeUserWithEmployee('system_admin', $org, null, 'ADM1');
        [, $emp] = $this->makeUserWithEmployee('employee', $org, null, 'EMP1');

        $period = PayrollPeriod::create([
            'code' => 'PAY-LOCK',
            'name' => 'Payroll Lock',
            'start_date' => '2026-10-01',
            'end_date' => '2026-10-31',
            'status' => 'draft',
        ]);

        $this->actingAs($hrStaff)->post(route('payroll.periods.publish', $period))->assertStatus(403);
        $this->actingAs($adminUser)->post(route('payroll.periods.publish', $period))->assertStatus(403);

        $faceService = app(FaceRecognitionService::class);
        $profile = $faceService->enroll($emp, [
            $this->deterministicDescriptor(0.1),
            $this->deterministicDescriptor(0.11),
            $this->deterministicDescriptor(0.12),
        ], true);

        $this->actingAs($hrStaff)
            ->post(route('biometrics.revoke', $profile), ['revocation_reason' => 'Unauthorized attempt'])
            ->assertStatus(403);
    }
}
