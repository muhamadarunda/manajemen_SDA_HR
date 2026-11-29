<?php

namespace App\Policies;

use App\Models\PayrollRecord;
use App\Models\User;

class PayrollRecordPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAccessPayroll();
    }

    public function view(User $user, PayrollRecord $record): bool
    {
        if ($user->canAccessPayroll()) {
            return true;
        }

        $record->loadMissing('employee', 'period');

        return $record->employee?->user_id === $user->id
            && $record->period?->isPublished();
    }

    public function manage(User $user): bool
    {
        return $user->canAccessPayroll();
    }
}
