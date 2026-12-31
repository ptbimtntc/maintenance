<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'machine_no',
    'machine_type',
    'belt_used',
    'tension_unit',
    'tension_390h',
    'tension_1400xpz',
    'tension_480h_gb',
    'tension_480h_ll',
])]
class BeltLlBfoldMachine extends Model {}
