<?php

namespace Tests;

use App\Models\Department;
use App\Models\Employee;
use App\Models\LeaveType;
use App\Models\Position;
use App\Models\SalaryComponent;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\WorkLocation;
use Illuminate\Support\Facades\Hash;

trait CreatesHrisFixtures
{
    protected function seedCoreOrganization(bool $configureGps = true): array
    {
        SystemSetting::setValue('face_verification_threshold', '0.60', 'biometric');
        SystemSetting::setValue('face_model_version', 'vladmandic-faceapi-1.7.15-tiny320', 'biometric');
        SystemSetting::setValue('face_consent_version', 'v1.0', 'biometric');

        $dept = Department::create(['code' => 'PROD', 'name' => 'Production', 'is_active' => true]);
        $otherDept = Department::create(['code' => 'QC', 'name' => 'Quality Control', 'is_active' => true]);

        $posOp = Position::create(['department_id' => $dept->id, 'code' => 'PROD-OP', 'title' => 'Operator', 'level' => 'operator', 'is_active' => true]);
        $posSup = Position::create(['department_id' => $dept->id, 'code' => 'PROD-SUP', 'title' => 'Supervisor', 'level' => 'supervisor', 'is_active' => true]);
        $posQc = Position::create(['department_id' => $otherDept->id, 'code' => 'QC-INS', 'title' => 'QC Inspector', 'level' => 'staff', 'is_active' => true]);

        $location = WorkLocation::create([
            'code' => 'PLANT-T1',
            'name' => 'Test Plant',
            'latitude' => $configureGps ? -6.2000000 : null,
            'longitude' => $configureGps ? 106.8166667 : null,
            'geofence_radius_meters' => 150,
            'max_gps_accuracy_meters' => 100,
            'is_configured' => $configureGps,
            'is_active' => true,
        ]);

        LeaveType::create([
            'code' => 'ANNUAL',
            'name' => 'Cuti Tahunan',
            'default_annual_quota' => 12,
            'deducts_balance' => true,
            'is_paid' => true,
            'requires_document' => false,
            'is_active' => true,
        ]);

        SalaryComponent::create(['code' => 'BASIC', 'name' => 'Gaji Pokok', 'type' => 'income', 'default_amount' => 5000000]);
        SalaryComponent::create(['code' => 'FIXED_ALLOW', 'name' => 'Tunjangan Tetap', 'type' => 'income', 'default_amount' => 500000]);
        SalaryComponent::create(['code' => 'OTHER_DED', 'name' => 'Potongan Lain', 'type' => 'deduction', 'default_amount' => 0]);

        return compact('dept', 'otherDept', 'posOp', 'posSup', 'posQc', 'location');
    }

    protected function makeUserWithEmployee(string $role, array $org, ?Employee $supervisor = null, string $codeSuffix = '001'): array
    {
        $user = User::create([
            'name' => "User {$role} {$codeSuffix}",
            'email' => "{$role}.{$codeSuffix}@hris.local",
            'password' => Hash::make('Password123!'),
            'role' => $role,
            'is_active' => true,
            'can_access_payroll' => $role === 'payroll_officer',
            'can_access_biometrics' => $role === 'hr_manager',
        ]);

        $employee = Employee::create([
            'user_id' => $user->id,
            'employee_code' => "EMP-{$codeSuffix}",
            'full_name' => "Employee {$codeSuffix}",
            'gender' => 'male',
            'email' => $user->email,
            'join_date' => '2025-01-01',
            'employment_type' => 'shift',
            'employment_status' => 'permanent',
            'department_id' => $org['dept']->id,
            'position_id' => $role === 'supervisor' ? $org['posSup']->id : $org['posOp']->id,
            'supervisor_id' => $supervisor?->id,
            'work_location_id' => $org['location']->id,
            'is_active' => true,
        ]);

        return [$user, $employee];
    }

    protected function deterministicDescriptor(float $baseValue = 0.1): array
    {
        return array_fill(0, 128, $baseValue);
    }
}
