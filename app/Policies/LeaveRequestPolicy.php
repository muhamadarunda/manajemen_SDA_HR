<?php

namespace App\Policies;

use App\Models\LeaveRequest;
use App\Models\User;

class LeaveRequestPolicy
{
    public function view(User $user, LeaveRequest $leaveRequest): bool
    {
        if ($user->hasRole('hr_manager', 'hr_staff')) {
            return true;
        }

        $leaveRequest->loadMissing('employee');

        if ($leaveRequest->employee?->user_id === $user->id) {
            return true;
        }

        if ($user->hasRole('supervisor')) {
            return $leaveRequest->employee?->supervisor_id === $user->employee?->id;
        }

        return false;
    }

    public function supervisorAction(User $user, LeaveRequest $leaveRequest): bool
    {
        if (! $user->hasRole('supervisor')) {
            return false;
        }

        $leaveRequest->loadMissing('employee');

        return $leaveRequest->employee?->supervisor_id === $user->employee?->id;
    }

    public function hrAction(User $user, LeaveRequest $leaveRequest): bool
    {
        return $user->hasRole('hr_manager', 'hr_staff');
    }

    public function cancel(User $user, LeaveRequest $leaveRequest): bool
    {
        if ($user->hasRole('hr_manager')) {
            return true;
        }

        $leaveRequest->loadMissing('employee');

        return $leaveRequest->employee?->user_id === $user->id
            && in_array($leaveRequest->status, ['pending_supervisor', 'pending_hr'], true);
    }
}
