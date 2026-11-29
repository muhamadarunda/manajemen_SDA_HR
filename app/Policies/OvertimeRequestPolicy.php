<?php

namespace App\Policies;

use App\Models\OvertimeRequest;
use App\Models\User;

class OvertimeRequestPolicy
{
    public function view(User $user, OvertimeRequest $overtimeRequest): bool
    {
        if ($user->hasRole('hr_manager', 'hr_staff')) {
            return true;
        }

        $overtimeRequest->loadMissing('employee');

        if ($overtimeRequest->employee?->user_id === $user->id) {
            return true;
        }

        if ($user->hasRole('supervisor')) {
            return $overtimeRequest->employee?->supervisor_id === $user->employee?->id;
        }

        return false;
    }

    public function supervisorAction(User $user, OvertimeRequest $overtimeRequest): bool
    {
        if (! $user->hasRole('supervisor')) {
            return false;
        }

        $overtimeRequest->loadMissing('employee');

        return $overtimeRequest->employee?->supervisor_id === $user->employee?->id;
    }

    public function hrValidate(User $user, OvertimeRequest $overtimeRequest): bool
    {
        return $user->hasRole('hr_manager', 'hr_staff');
    }
}
