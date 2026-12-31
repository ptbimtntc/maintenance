<?php

namespace App\Services;

use App\Models\BeltLlBfoldCycle;
use App\Models\BeltLlBfoldInspectionItem;
use App\Models\BeltLlBfoldMachine;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class BeltLlBfoldCycleService
{
    public const CYCLE_WEEKS = 36;

    public const FIRST_CYCLE_START = '2027-07-04';

    public function nextStartDate(): string
    {
        return self::FIRST_CYCLE_START;
    }

    public function currentCycle(?CarbonInterface $today = null): ?BeltLlBfoldCycle
    {
        $today = ($today ?? now())->copy()->startOfDay();
        $firstStart = Carbon::parse(self::FIRST_CYCLE_START, config('app.timezone'))->startOfDay();

        if ($today->lt($firstStart)) {
            return null;
        }

        $elapsedWeeks = intdiv((int) $firstStart->diffInDays($today), self::CYCLE_WEEKS * 7);
        $cycleStart = $firstStart->copy()->addWeeks($elapsedWeeks * self::CYCLE_WEEKS);
        $cycleEnd = $cycleStart->copy()->addWeeks(self::CYCLE_WEEKS)->subDay();
        $cycleNumber = $elapsedWeeks + 1;

        return DB::transaction(function () use ($cycleStart, $cycleEnd, $cycleNumber) {
            $inserted = DB::table('belt_ll_bfold_cycles')->insertOrIgnore([
                'cycle_number' => $cycleNumber,
                'start_date' => $cycleStart->toDateString(),
                'end_date' => $cycleEnd->toDateString(),
                'inspection_items_snapshot' => json_encode(
                    BeltLlBfoldInspectionItem::query()
                        ->where('is_active', true)
                        ->orderBy('sort_order')
                        ->orderBy('id')
                        ->get(['code', 'section', 'label', 'input_type', 'options', 'standard', 'sort_order'])
                        ->map(fn (BeltLlBfoldInspectionItem $item) => [
                            'code' => $item->code,
                            'section' => $item->section,
                            'label' => $item->label,
                            'input_type' => $item->input_type,
                            'options' => $item->options ?? [],
                            'standard' => $item->standard,
                            'sort_order' => $item->sort_order,
                        ])->all()
                ),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $cycle = BeltLlBfoldCycle::query()
                ->where('start_date', $cycleStart->toDateString())
                ->firstOrFail();

            if ($inserted > 0) {
                $now = now();
                $machines = BeltLlBfoldMachine::query()
                    ->orderBy('machine_no')
                    ->get();
                $machines->chunk(200)->each(function ($batch) use ($cycle, $now) {
                    $rows = $batch->map(fn (BeltLlBfoldMachine $machine) => [
                        'cycle_id' => $cycle->id,
                        'machine_no' => $machine->machine_no,
                        'machine_type' => $machine->machine_type,
                        'belt_used' => $machine->belt_used,
                        'tension_unit' => $machine->tension_unit,
                        'tension_390h' => $machine->tension_390h,
                        'tension_1400xpz' => $machine->tension_1400xpz,
                        'tension_480h_gb' => $machine->tension_480h_gb,
                        'tension_480h_ll' => $machine->tension_480h_ll,
                        'status' => 'OPEN',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ])->all();

                    if ($rows !== []) {
                        DB::table('belt_ll_bfold_cycle_machines')->insertOrIgnore($rows);
                    }
                });
            }

            return $cycle->loadCount('machines');
        });
    }
}
