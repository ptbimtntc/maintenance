<?php

namespace Database\Seeders;

use App\Models\VacuumMotor;
use App\Models\VacuumMotorInstallation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class VacuumMotorSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/vacuum_motors_initial.csv');
        if (! file_exists($path)) {
            return;
        }

        $handle = fopen($path, 'r');
        $header = fgetcsv($handle);
        if (! $header) {
            fclose($handle);

            return;
        }

        DB::transaction(function () use ($handle) {
            while (($row = fgetcsv($handle)) !== false) {
                $motorNo = trim((string) ($row[0] ?? ''));
                if ($motorNo === '') {
                    continue;
                }

                $machineNo = trim((string) ($row[1] ?? ''));
                $machineNo = $machineNo === '' ? null : $machineNo;

                $lastPmRaw = trim((string) ($row[2] ?? ''));
                $lastPmDate = $lastPmRaw !== '' ? Carbon::parse($lastPmRaw) : null;

                $statusRaw = strtoupper(trim((string) ($row[3] ?? 'RUNNING')));
                $status = in_array($statusRaw, VacuumMotor::STATUSES, true) ? $statusRaw : VacuumMotor::STATUS_RUNNING;

                $nextPmDate = ($status !== VacuumMotor::STATUS_OFF && $lastPmDate)
                    ? VacuumMotor::calculateNextPmDate($lastPmDate)
                    : null;

                $motor = VacuumMotor::updateOrCreate(
                    ['motor_no' => $motorNo],
                    [
                        'machine_no' => $machineNo,
                        'status' => $status,
                        'last_pm_date' => $lastPmDate?->toDateString(),
                        'next_pm_date' => $nextPmDate?->toDateString(),
                    ]
                );

                if ($machineNo && ! $motor->installations()->exists()) {
                    VacuumMotorInstallation::create([
                        'motor_id' => $motor->id,
                        'machine_no' => $machineNo,
                        'installed_at' => ($lastPmDate ?? now())->toDateString(),
                        'action_type' => VacuumMotorInstallation::ACTION_INITIAL,
                        'notes' => 'Initial database motor vacuum',
                    ]);
                }
            }
        });

        fclose($handle);
    }
}
