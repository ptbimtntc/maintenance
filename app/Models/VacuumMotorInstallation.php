<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'motor_id',
    'machine_no',
    'installed_at',
    'removed_at',
    'order_number',
    'replaced_by_motor_id',
    'pm_record_id',
    'action_type',
    'performed_by',
    'notes',
])]
class VacuumMotorInstallation extends Model
{
    public const ACTION_INITIAL = 'INITIAL';
    public const ACTION_PM_REMOVAL = 'PM_REMOVAL';
    public const ACTION_SPARE_INSTALL = 'SPARE_INSTALL';
    public const ACTION_POST_PM_INSTALL = 'POST_PM_INSTALL';
    public const ACTION_EMERGENCY_REMOVAL = 'EMERGENCY_REMOVAL';
    public const ACTION_EMERGENCY_INSTALL = 'EMERGENCY_INSTALL';

    protected function casts(): array
    {
        return [
            'installed_at' => 'date',
            'removed_at' => 'date',
        ];
    }

    public function motor(): BelongsTo
    {
        return $this->belongsTo(VacuumMotor::class, 'motor_id');
    }

    public function replacedByMotor(): BelongsTo
    {
        return $this->belongsTo(VacuumMotor::class, 'replaced_by_motor_id');
    }

    public function pmRecord(): BelongsTo
    {
        return $this->belongsTo(VacuumMotorPm::class, 'pm_record_id');
    }

    public function performer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }
}
