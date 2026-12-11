<?php

namespace App\Models;

use App\Enums\RoleName;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'description', 'owner_id', 'visibility', 'share_superiors', 'share_team'])]
class Project extends Model
{
    public const VISIBILITIES = ['private', 'limited', 'everyone'];

    protected function casts(): array
    {
        return ['share_superiors' => 'boolean', 'share_team' => 'boolean'];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /** Users the owner granted edit rights to. */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'project_members')->withTimestamps();
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(ProjectTask::class)->orderBy('position')->orderBy('id');
    }

    public function visibilityLabel(): string
    {
        return match ($this->visibility) {
            'everyone' => 'Everyone',
            'limited' => collect([
                $this->share_superiors ? 'My superiors' : null,
                $this->share_team ? 'My team' : null,
            ])->filter()->implode(' + ') ?: 'Only me',
            default => 'Only me',
        };
    }

    /**
     * Projects the user may open:
     * - their own, or ones they were added to as editor,
     * - "everyone" projects,
     * - "superiors" projects owned by anyone below them in the supervisor chain,
     * - "team" projects owned by their direct supervisor (they are on that team).
     * Administrators see every project.
     */
    public function scopeVisibleTo($query, User $user)
    {
        if ($user->hasRole(RoleName::Administrator->value)) {
            return $query;
        }

        $employee = $user->employee;
        $subordinateUserIds = $employee ? self::subordinateUserIds($employee) : [];
        $supervisorUserId = $employee?->supervisor?->user_id;

        return $query->where(function ($q) use ($user, $subordinateUserIds, $supervisorUserId) {
            $q->where('owner_id', $user->id)
                ->orWhereHas('members', fn ($m) => $m->where('users.id', $user->id))
                ->orWhere('visibility', 'everyone');

            if ($subordinateUserIds !== []) {
                $q->orWhere(fn ($s) => $s->where('visibility', 'limited')
                    ->where('share_superiors', true)
                    ->whereIn('owner_id', $subordinateUserIds));
            }

            if ($supervisorUserId) {
                $q->orWhere(fn ($t) => $t->where('visibility', 'limited')
                    ->where('share_team', true)
                    ->where('owner_id', $supervisorUserId));
            }
        });
    }

    /** User ids of everyone below the employee in the supervisor chain (max 10 levels). */
    public static function subordinateUserIds(Employee $employee): array
    {
        $userIds = [];
        $seen = [$employee->id];
        $level = [$employee->id];

        for ($depth = 0; $depth < 10 && $level !== []; $depth++) {
            $reports = Employee::query()->whereIn('supervisor_id', $level)->whereNotIn('id', $seen)->get(['id', 'user_id']);
            $level = $reports->pluck('id')->all();
            $seen = array_merge($seen, $level);
            $userIds = array_merge($userIds, $reports->pluck('user_id')->filter()->all());
        }

        return array_values(array_unique($userIds));
    }
}
