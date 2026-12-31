<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['code', 'section', 'label', 'input_type', 'options', 'standard', 'sort_order', 'is_active'])]
class BeltLlBfoldInspectionItem extends Model
{
    protected function casts(): array
    {
        return [
            'options' => 'array',
            'is_active' => 'boolean',
        ];
    }
}
