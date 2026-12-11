<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['project_id', 'parent_id', 'position', 'name', 'start_date', 'end_date', 'progress',
    'is_milestone', 'assignee_id', 'predecessor_id', 'notes'])]
class ProjectTask extends Model
{
    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date', 'is_milestone' => 'boolean', 'progress' => 'integer'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('position')->orderBy('id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'assignee_id');
    }

    public function predecessor(): BelongsTo
    {
        return $this->belongsTo(self::class, 'predecessor_id');
    }

    /** True if $id is this task or one of its descendants (guards against parent loops). */
    public function isSelfOrDescendant(int $id): bool
    {
        if ($id === $this->id) {
            return true;
        }

        foreach ($this->children as $child) {
            if ($child->isSelfOrDescendant($id)) {
                return true;
            }
        }

        return false;
    }
}
