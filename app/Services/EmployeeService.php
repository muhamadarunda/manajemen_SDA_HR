<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\EmployeeHistory;
use App\Models\LeaveBalance;
use App\Models\LeaveType;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class EmployeeService
{
    public function __construct(private AuditLogService $auditLog)
    {
    }

    public function create(array $data, ?UploadedFile $photo = null, ?User $actor = null): Employee
    {
        return DB::transaction(function () use ($data, $photo, $actor) {
            $userId = $data['user_id'] ?? null;

            if (! $userId && ! empty($data['create_user_account'])) {
                $user = User::create([
                    'name' => $data['full_name'],
                    'email' => $data['email'],
                    'password' => Hash::make($data['initial_password'] ?? Str::password(16)),
                    'role' => $data['user_role'] ?? 'employee',
                    'is_active' => true,
                ]);
                $userId = $user->id;
            }

            $photoPath = null;
            if ($photo) {
                $photoPath = $this->storeProfilePhoto($photo);
            }

            $employeeData = collect($data)->only([
                'employee_code',
                'full_name',
                'gender',
                'date_of_birth',
                'email',
                'phone',
                'address',
                'join_date',
                'employment_type',
                'employment_status',
                'department_id',
                'position_id',
                'supervisor_id',
                'work_location_id',
                'contract_start',
                'contract_end',
                'emergency_contact_name',
                'emergency_contact_relation',
                'emergency_contact_phone',
                'education_level',
                'education_institution',
            ])->toArray();

            if ($actor === null || $actor->can('updateBankInfo', new Employee())) {
                $employeeData['bank_name'] = $data['bank_name'] ?? null;
                $employeeData['bank_account_number'] = $data['bank_account_number'] ?? null;
                $employeeData['bank_account_holder'] = $data['bank_account_holder'] ?? null;
            }

            $employeeData['user_id'] = $userId;
            $employeeData['profile_photo_path'] = $photoPath;
            $employeeData['is_active'] = true;

            $employee = Employee::create($employeeData);

            EmployeeHistory::create([
                'employee_id' => $employee->id,
                'changed_by' => $actor?->id ?? Auth::id(),
                'change_type' => 'created',
                'field_name' => 'record',
                'old_value' => null,
                'new_value' => $employee->employee_code.' - '.$employee->full_name,
                'notes' => 'Data karyawan dibuat.',
                'created_at' => now(),
            ]);

            $this->initializeAnnualLeaveBalances($employee, (int) now()->year);

            $this->auditLog->log(
                'employee_created',
                'Employee',
                $employee->id,
                "Created employee {$employee->employee_code} ({$employee->full_name}).",
                $actor?->id
            );

            return $employee;
        });
    }

    public function update(Employee $employee, array $data, ?UploadedFile $photo = null, ?User $actor = null): Employee
    {
        return DB::transaction(function () use ($employee, $data, $photo, $actor) {
            $updatable = [
                'employee_code',
                'full_name',
                'gender',
                'date_of_birth',
                'email',
                'phone',
                'address',
                'join_date',
                'employment_type',
                'employment_status',
                'department_id',
                'position_id',
                'supervisor_id',
                'work_location_id',
                'contract_start',
                'contract_end',
                'emergency_contact_name',
                'emergency_contact_relation',
                'emergency_contact_phone',
                'education_level',
                'education_institution',
                'user_id',
            ];

            if ($actor === null || $actor->can('updateBankInfo', $employee)) {
                $updatable = array_merge($updatable, [
                    'bank_name',
                    'bank_account_number',
                    'bank_account_holder',
                ]);
            }

            $trackedFields = [
                'full_name',
                'department_id',
                'position_id',
                'supervisor_id',
                'work_location_id',
                'employment_type',
                'employment_status',
                'contract_end',
            ];

            $payload = collect($data)->only($updatable)->toArray();

            if ($photo) {
                if ($employee->profile_photo_path && ! str_starts_with($employee->profile_photo_path, 'data:')) {
                    Storage::disk('public')->delete($employee->profile_photo_path);
                }
                $payload['profile_photo_path'] = $this->storeProfilePhoto($photo);
            }

            $actorId = $actor?->id ?? Auth::id();
            $changedSummary = [];

            foreach ($trackedFields as $field) {
                if (array_key_exists($field, $payload)) {
                    $old = $employee->getAttribute($field);
                    $oldStr = $old instanceof \Carbon\CarbonInterface ? $old->toDateString() : (string) $old;
                    $newStr = (string) ($payload[$field] ?? '');

                    if ($oldStr !== $newStr) {
                        EmployeeHistory::create([
                            'employee_id' => $employee->id,
                            'changed_by' => $actorId,
                            'change_type' => 'updated',
                            'field_name' => $field,
                            'old_value' => $oldStr !== '' ? $oldStr : null,
                            'new_value' => $newStr !== '' ? $newStr : null,
                            'notes' => $data['change_notes'] ?? null,
                            'created_at' => now(),
                        ]);
                        $changedSummary[] = $field;
                    }
                }
            }

            $employee->update($payload);

            $desc = $changedSummary !== []
                ? "Updated employee {$employee->employee_code} fields: ".implode(', ', $changedSummary)
                : "Updated employee {$employee->employee_code} profile details.";

            $this->auditLog->log('employee_updated', 'Employee', $employee->id, $desc, $actorId);

            return $employee->fresh();
        });
    }

    public function deactivate(Employee $employee, string $reason, ?string $employmentStatus = null, ?User $actor = null): Employee
    {
        return DB::transaction(function () use ($employee, $reason, $employmentStatus, $actor) {
            $actorId = $actor?->id ?? Auth::id();
            $newStatus = in_array($employmentStatus, ['resigned', 'terminated'], true)
                ? $employmentStatus
                : ($employee->employment_status === 'terminated' ? 'terminated' : 'resigned');

            $employee->update([
                'is_active' => false,
                'employment_status' => $newStatus,
                'deactivated_at' => now(),
                'deactivation_reason' => $reason,
            ]);

            if ($employee->user) {
                $employee->user->update(['is_active' => false]);
            }

            EmployeeHistory::create([
                'employee_id' => $employee->id,
                'changed_by' => $actorId,
                'change_type' => 'deactivated',
                'field_name' => 'is_active',
                'old_value' => '1',
                'new_value' => '0',
                'notes' => $reason,
                'created_at' => now(),
            ]);

            $this->auditLog->log(
                'employee_deactivated',
                'Employee',
                $employee->id,
                "Deactivated employee {$employee->employee_code} ({$newStatus}): {$reason}",
                $actorId
            );

            return $employee->fresh();
        });
    }

    public function initializeAnnualLeaveBalances(Employee $employee, int $year): void
    {
        $leaveTypes = LeaveType::query()->where('is_active', true)->where('deducts_balance', true)->get();

        foreach ($leaveTypes as $leaveType) {
            LeaveBalance::firstOrCreate(
                [
                    'employee_id' => $employee->id,
                    'leave_type_id' => $leaveType->id,
                    'year' => $year,
                ],
                [
                    'allocated_days' => $leaveType->default_annual_quota,
                    'used_days' => 0,
                    'remaining_days' => $leaveType->default_annual_quota,
                ]
            );
        }
    }

    private function storeProfilePhoto(UploadedFile $photo): string
    {
        if (config('filesystems.store_uploads_in_database')) {
            $mime = $photo->getMimeType() ?: 'image/jpeg';

            return 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($photo->getRealPath()));
        }

        return $photo->store('employees/photos', 'public');
    }
}
