<?php

namespace App\Policies;

use App\Models\Employee;
use App\Models\User;

class EmployeePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('hr_manager', 'hr_staff', 'supervisor');
    }

    public function view(User $user, Employee $employee): bool
    {
        if ($user->hasRole('hr_manager', 'hr_staff')) {
            return true;
        }

        if ($employee->user_id === $user->id) {
            return true;
        }

        if ($user->hasRole('supervisor')) {
            $supervisorEmployeeId = $user->employee?->id;

            return $supervisorEmployeeId !== null && $employee->supervisor_id === $supervisorEmployeeId;
        }

        if ($user->canAccessPayroll()) {
            return true;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->hasRole('hr_manager', 'hr_staff');
    }

    public function update(User $user, Employee $employee): bool
    {
        return $user->hasRole('hr_manager', 'hr_staff');
    }

    public function deactivate(User $user, Employee $employee): bool
    {
        return $user->hasRole('hr_manager');
    }

    public function viewBankInfo(User $user, Employee $employee): bool
    {
        return $user->canAccessPayroll()
            || $user->hasRole('hr_manager')
            || $employee->user_id === $user->id;
    }

    public function updateBankInfo(User $user, Employee $employee): bool
    {
        return $user->canAccessPayroll() || $user->hasRole('hr_manager');
    }
}
