<?php

namespace App\Policies;

use App\Enums\RoleName;
use App\Models\User;
use App\Models\VacuumMotor;

class VacuumMotorPolicy
{
    public function viewAny(User $user): bool
    {
        return ! $user->hasRole(RoleName::Guest->value);
    }

    public function performPm(User $user, ?VacuumMotor $motor = null): bool
    {
        return ! $user->hasRole(RoleName::Guest->value);
    }

    public function import(User $user): bool
    {
        return $this->viewAny($user) && $user->hasRole(RoleName::Administrator->value);
    }

    public function export(User $user): bool
    {
        return $this->viewAny($user);
    }
}
