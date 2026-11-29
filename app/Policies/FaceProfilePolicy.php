<?php

namespace App\Policies;

use App\Models\EmployeeFaceProfile;
use App\Models\User;

class FaceProfilePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAccessBiometrics();
    }

    public function revoke(User $user, EmployeeFaceProfile $profile): bool
    {
        return $user->canAccessBiometrics();
    }
}
