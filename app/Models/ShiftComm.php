<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

#[Fillable(['comm_date', 'shift', 'team', 'machine_no', 'machine_type', 'problem', 'is_torsion_shaft', 'progress', 'torsion_relay_status', 'construction', 'length_m', 'remark', 'created_by'])]
class ShiftComm extends Model
{
    /** Shift digit used inside the ID => label. The plant runs 3 shifts a day (defaulted by input time, see defaultShiftFor). */
    public const SHIFTS = [1 => 'Shift 1', 2 => 'Shift 2', 3 => 'Shift 3'];

    /** Teams rotate through the shifts (off-day system); NS is the Day team. */
    /** Estafet (hand-over) status of a Torsion Shaft problem. */
    public const TORSION_RELAY_STATUSES = [
        'not_started' => 'Belum dikerjakan',
        'in_progress' => 'Sedang dikerjakan',
        'next_shift' => 'Estafet shift berikutnya',
    ];

    public const TEAMS = ['A', 'B', 'C', 'D', 'NS'];

    /** Predefined machine catalog: machine_no => machine_type */
    public const MACHINE_CATALOG = [
        'DR-01' => 'Drawing Machine',
        'DR-02' => 'Drawing Machine',
        'DR-03' => 'Drawing Machine',
        'DR-04' => 'Drawing Machine',
        'DR-05' => 'Drawing Machine',
        'DR-06' => 'Drawing Machine',
        'DR-07' => 'Drawing Machine',
        'DR-08' => 'Drawing Machine',
        'DR-09' => 'Drawing Machine',
        'DR-10' => 'Drawing Machine',
        'DR-11' => 'Drawing Machine',
        'DR-12' => 'Drawing Machine',
        'GL-01' => 'Galvanizing Line',
        'GL-02' => 'Galvanizing Line',
        'GL-03' => 'Galvanizing Line',
        'GL-04' => 'Galvanizing Line',
        'GL-05' => 'Galvanizing Line',
        'ST-01' => 'Stranding Machine',
        'ST-02' => 'Stranding Machine',
        'ST-03' => 'Stranding Machine',
        'ST-04' => 'Stranding Machine',
        'ST-05' => 'Stranding Machine',
        'TB-01' => 'Tubular Strander',
        'TB-02' => 'Tubular Strander',
        'TB-03' => 'Tubular Strander',
        'BC-01' => 'Bunching Machine',
        'BC-02' => 'Bunching Machine',
        'BC-03' => 'Bunching Machine',
        'UT-01' => 'Utility & Compressor',
        'UT-02' => 'Utility & Compressor',
        'WS-01' => 'Workshop Equipment',
        'WS-02' => 'Workshop Equipment',
    ];

    /** Prefix rules for automatic machine type detection */
    public const MACHINE_PREFIX_RULES = [
        'DR-' => 'Drawing Machine',
        'DRW-' => 'Drawing Machine',
        'DR' => 'Drawing Machine',
        'GL-' => 'Galvanizing Line',
        'GLV-' => 'Galvanizing Line',
        'GL' => 'Galvanizing Line',
        'ST-' => 'Stranding Machine',
        'STR-' => 'Stranding Machine',
        'ST' => 'Stranding Machine',
        'TB-' => 'Tubular Strander',
        'TUB-' => 'Tubular Strander',
        'TB' => 'Tubular Strander',
        'BC-' => 'Bunching Machine',
        'BNC-' => 'Bunching Machine',
        'BC' => 'Bunching Machine',
        'UT-' => 'Utility & Compressor',
        'UTL-' => 'Utility & Compressor',
        'UT' => 'Utility & Compressor',
        'WS-' => 'Workshop Equipment',
        'WKS-' => 'Workshop Equipment',
        'WS' => 'Workshop Equipment',
    ];

    /** Lookup machine type by machine number, or null if unknown / empty */
    public static function lookupMachineType(?string $machineNo): ?string
    {
        if (! $machineNo) {
            return null;
        }

        $upper = strtoupper(trim($machineNo));

        // 1. Check database machines table first
        try {
            $dbType = Machine::where('machine_no', $upper)->value('machine_type');
            if ($dbType) {
                return $dbType;
            }
        } catch (\Throwable) {
            // fallback if table does not exist yet (e.g. during some migrations)
        }

        if (isset(self::MACHINE_CATALOG[$upper])) {
            return self::MACHINE_CATALOG[$upper];
        }

        foreach (self::MACHINE_PREFIX_RULES as $prefix => $type) {
            if (str_starts_with($upper, $prefix)) {
                return $type;
            }
        }

        return null;
    }

    protected function casts(): array
    {
        return [
            'comm_date' => 'date',
            'shift' => 'integer',
            'is_torsion_shaft' => 'boolean',
            'length_m' => 'integer',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function torsionRelayLabel(): ?string
    {
        return self::TORSION_RELAY_STATUSES[$this->torsion_relay_status]
            ?? ($this->torsion_relay_status === 'done' ? 'Selesai' : null);
    }

    public function shiftName(): string
    {
        return self::SHIFTS[$this->shift] ?? (string) $this->shift;
    }

    /** 08:00-16:00 => 1, 16:00-24:00 => 2, 00:00-08:00 => 3. */
    public static function defaultShiftFor(Carbon $at): int
    {
        return match (true) {
            $at->hour >= 8 && $at->hour < 16 => 1,
            $at->hour >= 16 => 2,
            default => 3,
        };
    }

    public static function defaultTeamFor(?Employee $employee): ?string
    {
        // The employee master "Shift" is really the team: named A, B, C, D or NS.
        $name = strtoupper(trim((string) $employee?->shift?->name));

        return in_array($name, self::TEAMS, true) ? $name : null;
    }

    /** Repeat-problem threshold: this many Torsion Shaft problems on one machine within the window. */
    public const REPEAT_THRESHOLD = 4;

    public const REPEAT_WINDOW_DAYS = 7;

    public const EDIT_GRACE_PERIOD_HOURS = 24;

    public const DELETE_GRACE_PERIOD_HOURS = 24;

    public static function deleteGracePeriodHours(): int
    {
        return Setting::getInt('shift_comm_delete_grace_period_hours', self::DELETE_GRACE_PERIOD_HOURS);
    }

    public function isWithinDeleteGracePeriod(?Carbon $now = null): bool
    {
        if (! $this->created_at) {
            return true;
        }

        return $this->created_at->copy()->addHours(self::deleteGracePeriodHours())->gte($now ?? now());
    }

    public static function repeatWindowDays(): int
    {
        return Setting::getInt('shift_comm_repeat_window_days', self::REPEAT_WINDOW_DAYS);
    }

    public static function repeatThreshold(): int
    {
        return Setting::getInt('shift_comm_repeat_threshold', self::REPEAT_THRESHOLD);
    }

    public static function editGracePeriodHours(): int
    {
        return Setting::getInt('shift_comm_edit_grace_period_hours', self::EDIT_GRACE_PERIOD_HOURS);
    }

    public function isWithinEditGracePeriod(?Carbon $now = null): bool
    {
        $hours = self::editGracePeriodHours();
        if ($hours <= 0) {
            return true;
        }

        if (! $this->created_at) {
            return true;
        }

        $now ??= now();

        return $this->created_at->copy()->addHours($hours)->gte($now);
    }

    /**
     * Machines with repeated Torsion Shaft problems, most problems first. Per
     * machine the window rolls back N days from its latest record; machine
     * numbers match regardless of case, spaces and hyphens ("M-001" = "m001").
     * A warning clears once a shift after the machine's latest Torsion Shaft
     * record has started without a new Torsion Shaft record for it.
     *
     * @return list<array{machine: string, count: int, first: Carbon, last: Carbon, slot: int, records: Collection<int, self>}>
     */
    public static function repeatTorsionWarnings(?Carbon $now = null): array
    {
        $now ??= now();
        $currentSlot = self::shiftSlot($now->toDateString(), self::defaultShiftFor($now));
        $windowDays = self::repeatWindowDays();
        $threshold = self::repeatThreshold();

        return static::query()
            ->where('is_torsion_shaft', true)
            ->orderBy('comm_date')
            ->orderBy('shift')
            ->get(['id', 'comm_number', 'machine_no', 'machine_type', 'problem', 'construction', 'torsion_relay_status', 'comm_date', 'shift', 'team'])
            ->groupBy(fn (self $c) => strtoupper(preg_replace('/[^[:alnum:]]/u', '', $c->machine_no)))
            ->map(function ($records) use ($windowDays) {
                $last = $records->last()->comm_date;
                $inWindow = $records->filter(fn (self $c) => $c->comm_date->gte($last->copy()->subDays($windowDays)));

                return [
                    'machine' => $records->last()->machine_no,
                    'count' => $inWindow->count(),
                    'first' => $inWindow->first()->comm_date,
                    'last' => $last,
                    'slot' => self::shiftSlot($last->toDateString(), $records->last()->shift),
                    'records' => $inWindow->values(),
                ];
            })
            ->filter(fn (array $w) => $w['count'] >= $threshold && $w['slot'] >= $currentSlot)
            ->sortByDesc('count')
            ->values()
            ->all();
    }

    /** Position of a date + shift on one continuous timeline (3 shifts a day). */
    private static function shiftSlot(string $date, int $shift): int
    {
        return Carbon::parse($date)->diffInDays(Carbon::parse('2000-01-01'), true) * 3 + ($shift - 1);
    }

    /** Most-used constructions first, for the autocomplete suggestions. */
    public static function constructionSuggestions(int $limit = 300): array
    {
        return static::query()
            ->whereNotNull('construction')
            ->where('construction', '!=', '')
            ->select('construction', DB::raw('count(*) as uses'))
            ->groupBy('construction')
            ->orderByDesc('uses')
            ->orderBy('construction')
            ->limit($limit)
            ->pluck('construction')
            ->all();
    }

    /** Creates a record with the next running number for its date + shift. */
    public static function createNumbered(array $data): self
    {
        $prefix = Carbon::parse($data['comm_date'])->format('ymd').$data['shift'];

        for ($attempt = 1; ; $attempt++) {
            try {
                return DB::transaction(function () use ($data, $prefix) {
                    $last = static::query()->where('comm_number', 'like', $prefix.'__%')->max('comm_number');
                    $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

                    $comm = new static($data);
                    $comm->comm_number = $prefix.str_pad((string) $next, 2, '0', STR_PAD_LEFT);
                    $comm->save();

                    return $comm;
                });
            } catch (UniqueConstraintViolationException $e) {
                // Another entry took the number between the read and the write.
                if ($attempt >= 5) {
                    throw $e;
                }
            }
        }
    }
}
