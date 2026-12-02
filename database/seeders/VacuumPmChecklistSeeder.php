<?php

namespace Database\Seeders;

use App\Models\VacuumPmChecklistItem;
use Illuminate\Database\Seeder;

class VacuumPmChecklistSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/vacuum_pm_checklist_items.csv');
        if (! file_exists($path)) {
            return;
        }

        $handle = fopen($path, 'r');
        $header = fgetcsv($handle);
        if (! $header) {
            fclose($handle);

            return;
        }

        $order = 1;
        while (($row = fgetcsv($handle)) !== false) {
            $section = trim((string) ($row[0] ?? ''));
            $itemName = trim((string) ($row[1] ?? ''));
            if ($itemName === '') {
                continue;
            }

            $standard = trim((string) ($row[2] ?? ''));
            $hasClean = (bool) ((int) ($row[3] ?? 0));
            $hasCheck = (bool) ((int) ($row[4] ?? 0));
            $hasLub = (bool) ((int) ($row[5] ?? 0));
            $hasRepl = (bool) ((int) ($row[6] ?? 0));

            VacuumPmChecklistItem::updateOrCreate(
                ['section' => $section, 'item_name' => $itemName],
                [
                    'standard' => $standard !== '' ? $standard : null,
                    'has_clean' => $hasClean,
                    'has_check' => $hasCheck,
                    'has_lub' => $hasLub,
                    'has_repl' => $hasRepl,
                    'sort_order' => $order++,
                    'is_active' => true,
                ]
            );
        }

        fclose($handle);
    }
}
