<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'cycle_id',
    'machine_no',
    'machine_type',
    'belt_used',
    'tension_unit',
    'tension_390h',
    'tension_1400xpz',
    'tension_480h_gb',
    'tension_480h_ll',
    'status',
    'inspected_by',
    'pic_name',
    'inspected_at',
    'order_number',
    'action_note',
    'inspection_data',
])]
class BeltLlBfoldCycleMachine extends Model
{
    public const STATUS_OPEN = 'OPEN';

    public const STATUS_FINISHED = 'FINISHED';

    protected function casts(): array
    {
        return [
            'inspected_at' => 'date',
            'inspection_data' => 'array',
        ];
    }

    public function cycle(): BelongsTo
    {
        return $this->belongsTo(BeltLlBfoldCycle::class, 'cycle_id');
    }

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspected_by');
    }
}
