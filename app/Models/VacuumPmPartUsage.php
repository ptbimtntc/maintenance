<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['pm_record_id', 'part_id', 'part_code', 'part_name', 'quantity', 'unit_price', 'subtotal'])]
class VacuumPmPartUsage extends Model
{
    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    public function pmRecord(): BelongsTo
    {
        return $this->belongsTo(VacuumMotorPm::class, 'pm_record_id');
    }

    public function part(): BelongsTo
    {
        return $this->belongsTo(VacuumPart::class, 'part_id');
    }
}
