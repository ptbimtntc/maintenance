<?php

namespace App\Policies;

use App\Enums\RoleName;
use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    public function create(User $user): bool
    {
        return ! $user->hasRole(RoleName::Guest->value);
    }

    public function view(User $user, Project $project): bool
    {
        return ! $user->hasRole(RoleName::Guest->value)
            && Project::query()->visibleTo($user)->whereKey($project->id)->exists();
    }

    /** Add/edit/delete tasks: owner, editors (members) or Administrator. */
    public function edit(User $user, Project $project): bool
    {
        return $this->manage($user, $project)
            || $project->members()->where('users.id', $user->id)->exists();
    }

    /** Project settings, visibility, editors, delete: owner or Administrator. */
    public function manage(User $user, Project $project): bool
    {
        return $user->id === $project->owner_id || $user->hasRole(RoleName::Administrator->value);
    }
}
