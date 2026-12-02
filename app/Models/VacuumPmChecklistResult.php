<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'pm_record_id',
    'checklist_item_id',
    'section_snapshot',
    'item_name_snapshot',
    'standard_snapshot',
    'is_checked',
    'clean_checked',
    'check_checked',
    'lub_checked',
    'repl_checked',
    'inspection_result',
    'notes',
    'archived_at',
])]
class VacuumPmChecklistResult extends Model
{
    protected function casts(): array
    {
        return [
            'is_checked' => 'boolean',
            'clean_checked' => 'boolean',
            'check_checked' => 'boolean',
            'lub_checked' => 'boolean',
            'repl_checked' => 'boolean',
            'archived_at' => 'datetime',
        ];
    }

    public function pmRecord(): BelongsTo
    {
        return $this->belongsTo(VacuumMotorPm::class, 'pm_record_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(VacuumPmChecklistItem::class, 'checklist_item_id');
    }
}
