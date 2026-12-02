<?php

namespace Database\Seeders;

use App\Models\VacuumPart;
use Illuminate\Database\Seeder;

class VacuumPartSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/vacuum_parts.csv');
        if (! file_exists($path)) {
            return;
        }

        $handle = fopen($path, 'r');
        $header = fgetcsv($handle);
        if (! $header) {
            fclose($handle);

            return;
        }

        while (($row = fgetcsv($handle)) !== false) {
            $partCode = trim((string) ($row[0] ?? ''));
            $partName = trim((string) ($row[1] ?? ''));
            if ($partName === '') {
                continue;
            }

            $unitPrice = (float) str_replace([',', ' '], ['', ''], (string) ($row[2] ?? '0'));

            VacuumPart::updateOrCreate(
                ['part_code' => $partCode !== '' ? $partCode : null, 'part_name' => $partName],
                [
                    'unit_price' => $unitPrice,
                    'is_active' => true,
                ]
            );
        }

        fclose($handle);
    }
}
