<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['code', 'section', 'item_name', 'standard', 'has_clean', 'has_check', 'has_lub', 'has_repl', 'requires_input', 'sort_order', 'is_active'])]
class VacuumPmChecklistItem extends Model
{
    protected function casts(): array
    {
        return [
            'has_clean' => 'boolean',
            'has_check' => 'boolean',
            'has_lub' => 'boolean',
            'has_repl' => 'boolean',
            'requires_input' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
