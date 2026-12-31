<?php

namespace App\Console\Commands;

use App\Services\BeltLlBfoldCycleService;
use Illuminate\Console\Command;

class PrepareBeltLlBfoldCycle extends Command
{
    protected $signature = 'app:prepare-belt-ll-bfold-cycle';

    protected $description = 'Create the current global Belt LL BFOLD inspection cycle when it is due';

    public function handle(BeltLlBfoldCycleService $cycles): int
    {
        $cycle = $cycles->currentCycle();

        if (! $cycle) {
            $this->info('The first Belt LL BFOLD cycle starts on '.$cycles->nextStartDate().'.');

            return self::SUCCESS;
        }

        $this->info("Cycle {$cycle->cycle_number} is ready with {$cycle->machines_count} machine(s).");

        return self::SUCCESS;
    }
}
