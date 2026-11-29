<?php

namespace Tests\Feature;

use App\Models\OvertimeRequest;
use App\Services\OvertimeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\CreatesHrisFixtures;
use Tests\TestCase;

class OvertimeManagementTest extends TestCase
{
    use RefreshDatabase, CreatesHrisFixtures;

    public function test_overtime_submission_supervisor_approval_and_hr_validation(): void
    {
        $org = $this->seedCoreOrganization();
        [$hrManager] = $this->makeUserWithEmployee('hr_manager', $org, null, 'HRM');
        [$supUser, $supEmp] = $this->makeUserWithEmployee('supervisor', $org, null, 'SUP');
        [, $emp] = $this->makeUserWithEmployee('employee', $org, $supEmp, 'O01');

        $service = app(OvertimeService::class);
        $ot = $service->submit($emp, [
            'overtime_date' => '2026-11-15',
            'planned_start' => '15:00',
            'planned_end' => '18:00',
            'reason' => 'Urgent batch finishing',
        ]);

        $this->assertEquals('pending', $ot->status);
        $this->assertEquals(180, $ot->planned_minutes);

        $ot = $service->supervisorApprove($ot, $supUser, 'Approved for line 1');
        $this->assertEquals('awaiting_validation', $ot->status);

        $ot = $service->hrValidate($ot, $hrManager, '15:00', '17:30', 'Actual clock verified');
        $this->assertEquals('validated', $ot->status);
        $this->assertEquals(150, $ot->actual_minutes);

        // Unvalidated overtime is NOT returned as validated
        $service->submit($emp, [
            'overtime_date' => '2026-11-16',
            'planned_start' => '15:00',
            'planned_end' => '17:00',
            'reason' => 'Pending only',
        ]);

        $validatedMinutes = OvertimeRequest::where('employee_id', $emp->id)
            ->where('status', 'validated')
            ->sum('actual_minutes');

        $this->assertEquals(150, $validatedMinutes);
    }
}
