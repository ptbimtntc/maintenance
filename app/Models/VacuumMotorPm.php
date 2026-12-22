<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

#[Fillable([
    'motor_id',
    'removed_motor_id',
    'origin_machine_no',
    'replacement_motor_id',
    'order_number',
    'removal_date',
    'replacement_install_date',
    'target_pm_date',
    'pm_completed_date',
    'reinstall_date',
    'reinstall_machine_no',
    'pm_result_status',
    'status',
    'transaction_type',
    'technician_id',
    'technician_name',
    'notes',
    'checklist_comment',
    'pressure_before_mbar',
    'pressure_after_mbar',
    'motor_rotation_ok',
])]
class VacuumMotorPm extends Model
{
    public const STATUS_IN_PROGRESS = 'IN_PROGRESS';
    public const STATUS_COMPLETED = 'COMPLETED';
    public const TRANSACTION_PM = 'PM';
    public const TRANSACTION_EMERGENCY = 'EMERGENCY';

    protected function casts(): array
    {
        return [
            'removal_date' => 'date',
            'replacement_install_date' => 'date',
            'target_pm_date' => 'date',
            'pm_completed_date' => 'date',
            'reinstall_date' => 'date',
        ];
    }

    public function motor(): BelongsTo
    {
        return $this->belongsTo(VacuumMotor::class, 'motor_id');
    }

    public function removedMotor(): BelongsTo
    {
        return $this->belongsTo(VacuumMotor::class, 'removed_motor_id');
    }

    public function replacementMotor(): BelongsTo
    {
        return $this->belongsTo(VacuumMotor::class, 'replacement_motor_id');
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technician_id');
    }

    public function checklistResults(): HasMany
    {
        return $this->hasMany(VacuumPmChecklistResult::class, 'pm_record_id');
    }

    public function partUsages(): HasMany
    {
        return $this->hasMany(VacuumPmPartUsage::class, 'pm_record_id');
    }

    public function checklistArchive(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(VacuumPmChecklistArchive::class, 'pm_record_id');
    }

    public static function checklistRetentionDays(): int
    {
        return Setting::getInt('vacuum_pm_checklist_retention_days', 365);
    }

    public function totalCost(): float
    {
        return (float) $this->partUsages->sum('subtotal');
    }

    public static function determineResultStatus(Carbon $completedDate, ?Carbon $targetPmDate): string
    {
        if (! $targetPmDate) {
            return VacuumMotor::PM_HOLD;
        }

        $deadline = $targetPmDate->copy()->addDays(VacuumMotor::TOLERANCE_AFTER_DAYS)->startOfDay();

        return $completedDate->copy()->startOfDay()->lte($deadline)
            ? VacuumMotor::PM_OPEN
            : VacuumMotor::PM_MISS;
    }
}
