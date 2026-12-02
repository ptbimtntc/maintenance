<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'pm_record_id',
    'motor_id',
    'motor_no',
    'order_number',
    'pm_date',
    'checklist_snapshot',
    'archived_at',
    'purged_at',
    'archived_by',
])]
class VacuumPmChecklistArchive extends Model
{
    protected function casts(): array
    {
        return [
            'pm_date' => 'date',
            'checklist_snapshot' => 'array',
            'archived_at' => 'datetime',
            'purged_at' => 'datetime',
        ];
    }

    public function pmRecord(): BelongsTo
    {
        return $this->belongsTo(VacuumMotorPm::class, 'pm_record_id');
    }

    public function motor(): BelongsTo
    {
        return $this->belongsTo(VacuumMotor::class, 'motor_id');
    }
}
