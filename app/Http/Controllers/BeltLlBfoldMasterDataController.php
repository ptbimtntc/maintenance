<?php

namespace App\Http\Controllers;

use App\Concerns\ExportsSpreadsheet;
use App\Models\BeltLlBfoldInspectionItem;
use App\Models\BeltLlBfoldMachine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Exception as SpreadsheetReaderException;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BeltLlBfoldMasterDataController extends Controller
{
    use ExportsSpreadsheet;

    private const MACHINE_EXPORT_HEADERS = [
        'No. Mesin',
        'Tipe Mesin',
        'Belt yang digunakan',
        'Satuan Frekuensi',
        'Standar 390H',
        'Standar 1400XPZ',
        'Standar 480H GB',
        'Standar 480H LL',
    ];

    private const MACHINE_IMPORT_COLUMNS = [
        'machine_no' => ['no. mesin', 'no mesin', 'machine_no'],
        'machine_type' => ['tipe mesin', 'machine_type'],
        'belt_used' => ['belt yang digunakan', 'belt', 'belt_used'],
        'tension_unit' => ['satuan frekuensi', 'satuan tension', 'tension_unit'],
        'tension_390h' => ['standar 390h', 'tension_390h'],
        'tension_1400xpz' => ['standar 1400xpz', 'tension_1400xpz'],
        'tension_480h_gb' => ['standar 480h gb', 'tension_480h_gb'],
        'tension_480h_ll' => ['standar 480h ll', 'tension_480h_ll'],
    ];

    public function index(): RedirectResponse
    {
        return redirect()->route('reliability.master-data.index', ['tab' => 'belt-bfold']);
    }

    public function storeMachine(Request $request): RedirectResponse
    {
        BeltLlBfoldMachine::query()->create($this->validateMachine($request));

        return $this->masterRedirect('Master mesin Belt LL BFOLD berhasil ditambahkan.');
    }

    public function updateMachine(Request $request, BeltLlBfoldMachine $machine): RedirectResponse
    {
        $machine->update($this->validateMachine($request, $machine));

        return $this->masterRedirect('Master mesin Belt LL BFOLD berhasil diperbarui.');
    }

    public function destroyMachine(BeltLlBfoldMachine $machine): RedirectResponse
    {
        $machine->delete();

        return $this->masterRedirect('Mesin dihapus dari master aktif; histori siklus sebelumnya tetap tersimpan.');
    }

    public function exportMachines(): StreamedResponse
    {
        $machines = BeltLlBfoldMachine::query()
            ->orderBy('machine_no')
            ->get();
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Master Mesin PM C&B');
        $sheet->fromArray(self::MACHINE_EXPORT_HEADERS, null, 'A1');
        $sheet->getStyle('A1:H1')->getFont()->setBold(true);

        foreach ($machines as $index => $machine) {
            $row = $index + 2;
            $sheet->setCellValueExplicit('A'.$row, (string) $machine->machine_no, DataType::TYPE_STRING);
            foreach ([
                'machine_type',
                'belt_used',
                'tension_unit',
                'tension_390h',
                'tension_1400xpz',
                'tension_480h_gb',
                'tension_480h_ll',
            ] as $columnIndex => $field) {
                $sheet->setCellValue(chr(66 + $columnIndex).$row, $machine->{$field});
            }
        }

        foreach (range('A', 'H') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(
            fn () => $writer->save('php://output'),
            'master-database-pm-cb-inspection-'.now()->format('Y-m-d').'.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    public function previewMachineImport(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx', 'max:10240'],
        ]);

        try {
            $rows = (new XlsxReader)
                ->load($request->file('file')->getRealPath())
                ->getActiveSheet()
                ->toArray(null, true, true, false);
        } catch (SpreadsheetReaderException $exception) {
            report($exception);

            return $this->masterRedirectWithErrors('File XLSX tidak dapat dibaca. Ekspor template terbaru lalu coba kembali.');
        }

        $header = array_map(fn ($cell) => mb_strtolower(trim((string) $cell)), array_shift($rows) ?? []);
        $columns = [];

        foreach (self::MACHINE_IMPORT_COLUMNS as $field => $aliases) {
            foreach ($aliases as $alias) {
                $index = array_search($alias, $header, true);
                if ($index !== false) {
                    $columns[$field] = $index;
                    break;
                }
            }
        }

        $missingColumns = array_diff(array_keys(self::MACHINE_IMPORT_COLUMNS), array_keys($columns));
        if ($missingColumns !== []) {
            return $this->masterRedirectWithErrors(
                'Header file tidak lengkap. Gunakan file hasil Export XLSX sebagai template dan jangan menghapus kolom.'
            );
        }

        $dataRows = array_filter($rows, fn (array $row) => collect($row)->contains(fn ($cell) => trim((string) $cell) !== ''));
        if (count($dataRows) > 2000) {
            return $this->masterRedirectWithErrors('Import dibatasi maksimal 2.000 baris per file.');
        }

        $preview = [];
        $seen = [];

        foreach ($dataRows as $index => $row) {
            $rowNumber = $index + 2;
            $machineNo = trim((string) ($row[$columns['machine_no']] ?? ''));
            $machineType = trim((string) ($row[$columns['machine_type']] ?? ''));
            $normalizedNo = mb_strtolower($machineNo);
            $errors = [];
            $values = [
                'machine_no' => $machineNo,
                'machine_type' => $machineType,
                'belt_used' => $this->nullableCell($row[$columns['belt_used']] ?? null),
                'tension_unit' => $this->nullableCell($row[$columns['tension_unit']] ?? null),
            ];

            if ($machineNo === '') {
                $errors[] = 'No. Mesin wajib diisi.';
            } elseif (mb_strlen($machineNo) > 50) {
                $errors[] = 'No. Mesin maksimal 50 karakter.';
            } elseif (isset($seen[$normalizedNo])) {
                $errors[] = "Duplikat No. Mesin pada baris {$seen[$normalizedNo]} dan {$rowNumber}.";
            } else {
                $seen[$normalizedNo] = $rowNumber;
            }

            if ($machineType === '') {
                $errors[] = 'Tipe Mesin wajib diisi.';
            } elseif (mb_strlen($machineType) > 50) {
                $errors[] = 'Tipe Mesin maksimal 50 karakter.';
            }

            foreach (['tension_390h', 'tension_1400xpz', 'tension_480h_gb', 'tension_480h_ll'] as $field) {
                $rawValue = trim((string) ($row[$columns[$field]] ?? ''));
                if ($rawValue === '') {
                    $values[$field] = null;
                } elseif (! is_numeric($rawValue) || (float) $rawValue < 0) {
                    $values[$field] = null;
                    $errors[] = self::MACHINE_IMPORT_COLUMNS[$field][0].' harus angka nol atau lebih.';
                } else {
                    $values[$field] = $rawValue;
                }
            }

            foreach (['belt_used' => 50, 'tension_unit' => 20] as $field => $maxLength) {
                if ($values[$field] !== null && mb_strlen($values[$field]) > $maxLength) {
                    $errors[] = self::MACHINE_IMPORT_COLUMNS[$field][0]." maksimal {$maxLength} karakter.";
                }
            }

            $existing = $machineNo === ''
                ? null
                : BeltLlBfoldMachine::query()->whereRaw('LOWER(machine_no) = ?', [$normalizedNo])->first();

            $preview[] = [
                ...$values,
                'row' => $rowNumber,
                'action' => $existing ? 'PERBARUI' : 'TAMBAH',
                'errors' => array_values(array_unique($errors)),
            ];
        }

        if ($preview === []) {
            return $this->masterRedirectWithErrors('File tidak memiliki baris data mesin untuk diimpor.');
        }

        $request->session()->put('belt_bfold_machine_import_preview', $preview);

        return $this->masterRedirect('Preview import siap. Periksa semua baris sebelum mengonfirmasi penyimpanan.');
    }

    public function confirmMachineImport(Request $request): RedirectResponse
    {
        $preview = $request->session()->get('belt_bfold_machine_import_preview', []);
        if ($preview === []) {
            return $this->masterRedirectWithErrors('Tidak ada preview import yang menunggu konfirmasi.');
        }

        if (collect($preview)->contains(fn (array $row) => ! empty($row['errors']))) {
            return $this->masterRedirectWithErrors('Preview masih memiliki baris tidak valid. Perbaiki file lalu upload kembali.');
        }

        $created = 0;
        $updated = 0;

        DB::transaction(function () use ($preview, &$created, &$updated): void {
            foreach ($preview as $row) {
                $machine = BeltLlBfoldMachine::query()
                    ->whereRaw('LOWER(machine_no) = ?', [mb_strtolower($row['machine_no'])])
                    ->first();

                if ($machine) {
                    $machine->update(collect($row)->only(array_keys(self::MACHINE_IMPORT_COLUMNS))->all());
                    $updated++;
                } else {
                    BeltLlBfoldMachine::query()->create(collect($row)->only(array_keys(self::MACHINE_IMPORT_COLUMNS))->all());
                    $created++;
                }
            }
        });

        $request->session()->forget('belt_bfold_machine_import_preview');

        return $this->masterRedirect("Import mesin PM C&B selesai: {$created} ditambahkan, {$updated} diperbarui.");
    }

    public function cancelMachineImport(Request $request): RedirectResponse
    {
        $request->session()->forget('belt_bfold_machine_import_preview');

        return $this->masterRedirect('Preview import dibatalkan. Tidak ada data yang disimpan.');
    }

    public function storeItem(Request $request): RedirectResponse
    {
        BeltLlBfoldInspectionItem::query()->create($this->validateItem($request));

        return $this->masterRedirect('Item inspeksi berhasil ditambahkan untuk siklus mendatang.');
    }

    public function updateItem(Request $request, BeltLlBfoldInspectionItem $item): RedirectResponse
    {
        $item->update($this->validateItem($request, $item));

        return $this->masterRedirect('Item inspeksi berhasil diperbarui untuk siklus mendatang.');
    }

    public function destroyItem(BeltLlBfoldInspectionItem $item): RedirectResponse
    {
        $item->delete();

        return $this->masterRedirect('Item inspeksi dihapus dari siklus mendatang; snapshot histori tidak berubah.');
    }

    private function validateMachine(Request $request, ?BeltLlBfoldMachine $machine = null): array
    {
        return $request->validate([
            'machine_no' => [
                'required',
                'string',
                'max:50',
                Rule::unique('belt_ll_bfold_machines', 'machine_no')->ignore($machine?->id),
            ],
            'machine_type' => ['required', 'string', 'max:50'],
            'belt_used' => ['nullable', 'string', 'max:50'],
            'tension_unit' => ['nullable', 'string', 'max:20'],
            'tension_390h' => ['nullable', 'numeric', 'min:0'],
            'tension_1400xpz' => ['nullable', 'numeric', 'min:0'],
            'tension_480h_gb' => ['nullable', 'numeric', 'min:0'],
            'tension_480h_ll' => ['nullable', 'numeric', 'min:0'],
        ]);
    }

    private function validateItem(Request $request, ?BeltLlBfoldInspectionItem $item = null): array
    {
        $data = $request->validate([
            'code' => [
                'required',
                'alpha_dash:ascii',
                'max:60',
                Rule::unique('belt_ll_bfold_inspection_items', 'code')->ignore($item?->id),
            ],
            'section' => ['required', 'string', 'max:100'],
            'label' => ['required', 'string', 'max:255'],
            'input_type' => ['required', Rule::in(['select', 'number'])],
            'options_text' => ['nullable', 'string', 'max:5000'],
            'standard' => ['nullable', 'string', 'max:2000'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:10000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $options = collect(preg_split('/\r\n|\r|\n/', $data['options_text'] ?? ''))
            ->map(fn (string $option) => trim($option))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($data['input_type'] === 'select' && $options === []) {
            return validator($data, ['options_text' => ['required']])
                ->validate();
        }

        return [
            'code' => $data['code'],
            'section' => $data['section'],
            'label' => $data['label'],
            'input_type' => $data['input_type'],
            'options' => $data['input_type'] === 'select' ? $options : null,
            'standard' => $data['standard'] ?? null,
            'sort_order' => $data['sort_order'],
            'is_active' => (bool) ($data['is_active'] ?? false),
        ];
    }

    private function masterRedirect(string $message): RedirectResponse
    {
        return redirect()
            ->route('reliability.master-data.index', ['tab' => 'belt-bfold'])
            ->with('status', $message);
    }

    private function masterRedirectWithErrors(string $message): RedirectResponse
    {
        return redirect()
            ->route('reliability.master-data.index', ['tab' => 'belt-bfold'])
            ->withErrors(['file' => $message]);
    }

    private function nullableCell(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
