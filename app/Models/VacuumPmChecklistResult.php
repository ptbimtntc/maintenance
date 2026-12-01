<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['pm_record_id', 'checklist_item_id', 'is_checked', 'inspection_result', 'notes'])]
class VacuumPmChecklistResult extends Model
{
    protected function casts(): array
    {
        return [
            'is_checked' => 'boolean',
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
