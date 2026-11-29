<?php

namespace Tests\Feature;

use App\Models\Employee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\CreatesHrisFixtures;
use Tests\TestCase;

class EmployeeManagementTest extends TestCase
{
    use RefreshDatabase, CreatesHrisFixtures;

    public function test_hr_can_create_update_and_deactivate_employee_and_duplicate_code_rejected(): void
    {
        $org = $this->seedCoreOrganization();
        [$hrManager] = $this->makeUserWithEmployee('hr_manager', $org, null, 'HRM');

        $payload = [
            'employee_code' => 'EMP-900',
            'full_name' => 'Surya Pratama',
            'gender' => 'male',
            'email' => 'surya.pratama@hris.local',
            'join_date' => '2026-01-10',
            'employment_type' => 'operator',
            'employment_status' => 'probation',
            'department_id' => $org['dept']->id,
            'position_id' => $org['posOp']->id,
            'work_location_id' => $org['location']->id,
        ];

        $this->actingAs($hrManager)->post(route('employees.store'), $payload)->assertRedirect();

        $emp = Employee::where('employee_code', 'EMP-900')->firstOrFail();
        $this->assertTrue($emp->is_active);

        // Duplicate employee_code rejected
        $payload['email'] = 'another@hris.local';
        $this->actingAs($hrManager)
            ->post(route('employees.store'), $payload)
            ->assertSessionHasErrors('employee_code');

        // Update employee
        $this->actingAs($hrManager)->put(route('employees.update', $emp), array_merge($payload, [
            'email' => 'surya.pratama@hris.local',
            'full_name' => 'Surya Pratama Updated',
            'employment_status' => 'permanent',
        ]))->assertRedirect();

        $this->assertEquals('Surya Pratama Updated', $emp->fresh()->full_name);

        // Logical deactivation
        $this->actingAs($hrManager)->post(route('employees.deactivate', $emp), [
            'employment_status' => 'resigned',
            'deactivation_reason' => 'Resigned peacefully',
        ])->assertRedirect();

        $emp->refresh();
        $this->assertFalse($emp->is_active);
        $this->assertEquals('resigned', $emp->employment_status);
        $this->assertDatabaseHas('employee_histories', [
            'employee_id' => $emp->id,
            'change_type' => 'deactivated',
        ]);
    }
}
