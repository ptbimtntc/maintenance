<?php

namespace App\Policies;

use App\Enums\RoleName;
use App\Models\ShiftComm;
use App\Models\User;

class ShiftCommPolicy
{
    public function viewAny(User $user): bool
    {
        return ! $user->hasRole(RoleName::Guest->value);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    /** Anyone can read an entry; only its author or an Administrator can change it while within the edit grace period. */
    public function update(User $user, ShiftComm $comm): bool
    {
        if (! $comm->isWithinEditGracePeriod()) {
            return false;
        }

        return $this->viewAny($user)
            && ($user->id === $comm->created_by || $user->hasRole(RoleName::Administrator->value));
    }

    /**
     * An Administrator can always delete an entry; its author can delete it
     * only within the configurable delete grace period after creation.
     */
    public function delete(User $user, ShiftComm $comm): bool
    {
        if (! $this->viewAny($user)) {
            return false;
        }

        if ($user->hasRole(RoleName::Administrator->value)) {
            return true;
        }

        return $user->id === $comm->created_by && $comm->isWithinDeleteGracePeriod();
    }

    /** Only an Administrator can export Shift Comm entries. */
    public function export(User $user): bool
    {
        return $this->viewAny($user) && $user->hasRole(RoleName::Administrator->value);
    }

    /** Only an Administrator can import Shift Comm entries. */
    public function import(User $user): bool
    {
        return $this->viewAny($user) && $user->hasRole(RoleName::Administrator->value);
    }
}
