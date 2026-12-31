<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['cycle_number', 'start_date', 'end_date', 'inspection_items_snapshot'])]
class BeltLlBfoldCycle extends Model
{
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'inspection_items_snapshot' => 'array',
        ];
    }

    public function machines(): HasMany
    {
        return $this->hasMany(BeltLlBfoldCycleMachine::class, 'cycle_id');
    }
}
