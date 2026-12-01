<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['code', 'section', 'item_name', 'standard', 'requires_input', 'sort_order', 'is_active'])]
class VacuumPmChecklistItem extends Model
{
    protected function casts(): array
    {
        return [
            'requires_input' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
