<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

#[Fillable(['motor_no', 'machine_no', 'status', 'last_pm_date', 'next_pm_date', 'notes'])]
class VacuumMotor extends Model
{
    public const STATUS_RUNNING = 'RUNNING';
    public const STATUS_OFF = 'OFF';
    public const STATUS_SPARE = 'SPARE';

    public const STATUSES = [
        self::STATUS_RUNNING,
        self::STATUS_OFF,
        self::STATUS_SPARE,
    ];

    public const PM_HOLD = 'HOLD';
    public const PM_OPEN = 'OPEN';
    public const PM_FINISH_ON_TIME = 'FINISH ON TIME';
    public const PM_FINISHED = 'FINISHED';
    public const PM_MISS = 'MISS';

    public const PM_STATUSES = [
        self::PM_HOLD,
        self::PM_OPEN,
        self::PM_FINISH_ON_TIME,
        self::PM_FINISHED,
        self::PM_MISS,
    ];

    public const CYCLE_WEEKS = 30;
    public const OPEN_BEFORE_DAYS = 14;
    public const TOLERANCE_AFTER_DAYS = 14;

    protected function casts(): array
    {
        return [
            'last_pm_date' => 'date',
            'next_pm_date' => 'date',
        ];
    }

    public function pms(): HasMany
    {
        return $this->hasMany(VacuumMotorPm::class, 'motor_id')->orderByDesc('id');
    }

    public function removedPms(): HasMany
    {
        return $this->hasMany(VacuumMotorPm::class, 'removed_motor_id')->orderByDesc('id');
    }

    public function activePm(): HasOne
    {
        return $this->hasOne(VacuumMotorPm::class, 'motor_id')
            ->where(function ($query) {
                $query->where('motor_id', $this->id)
                    ->orWhere('removed_motor_id', $this->id);
            })
            ->where('status', VacuumMotorPm::STATUS_IN_PROGRESS)
            ->latestOfMany();
    }

    public function latestPm(): HasOne
    {
        return $this->hasOne(VacuumMotorPm::class, 'motor_id')
            ->where(function ($query) {
                $query->where('motor_id', $this->id)
                    ->orWhere('removed_motor_id', $this->id);
            })
            ->latestOfMany();
    }

    public function installations(): HasMany
    {
        return $this->hasMany(VacuumMotorInstallation::class, 'motor_id')->orderByDesc('installed_at')->orderByDesc('id');
    }

    public static function calculateNextPmDate(Carbon $baseDate): Carbon
    {
        return $baseDate->copy()->addWeeks(self::CYCLE_WEEKS);
    }

    /**
     * Determine current PM status based on motor status, latest PM state, and Next PM Date.
     * Motor OFF is excluded from PM scheduling.
     */
    public function pmStatus(?Carbon $today = null): ?string
    {
        if ($this->status === self::STATUS_OFF) {
            return null;
        }

        $latest = VacuumMotorPm::query()
            ->where(function ($query) {
                $query->where('motor_id', $this->id)
                    ->orWhere('removed_motor_id', $this->id)
                    ->orWhere('replacement_motor_id', $this->id);
            })
            ->orderByDesc('id')
            ->first();
        if ($latest && $latest->status === VacuumMotorPm::STATUS_COMPLETED && $latest->reinstall_date === null && $latest->pm_result_status) {
            return $latest->pm_result_status;
        }

        if (! $this->next_pm_date) {
            return null;
        }

        $today = ($today ?? now())->copy()->startOfDay();
        $next = $this->next_pm_date->copy()->startOfDay();
        $openFrom = $next->copy()->subDays(self::OPEN_BEFORE_DAYS);
        $missAfter = $next->copy()->addDays(self::TOLERANCE_AFTER_DAYS);

        if ($today->lt($openFrom)) {
            return self::PM_HOLD;
        }

        if ($today->lte($missAfter)) {
            return self::PM_OPEN;
        }

        return self::PM_MISS;
    }

    public function isPmActionable(?Carbon $today = null): bool
    {
        return in_array($this->pmStatus($today), [self::PM_OPEN, self::PM_MISS], true);
    }

    public function remainingDays(?Carbon $today = null): ?int
    {
        if ($this->status === self::STATUS_OFF || ! $this->next_pm_date) {
            return null;
        }

        $today = ($today ?? now())->copy()->startOfDay();

        return (int) $today->diffInDays($this->next_pm_date->copy()->startOfDay(), false);
    }

    public function remainingTimeLabel(?Carbon $today = null): string
    {
        $days = $this->remainingDays($today);
        if ($days === null) {
            return '-';
        }

        if ($days > 0) {
            return "{$days} hari lagi";
        }

        if ($days === 0) {
            return 'Hari ini';
        }

        return 'Lewat ' . abs($days) . ' hari';
    }
}
