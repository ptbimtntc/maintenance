<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\BeltLlBfoldInspectionItem;
use App\Models\BeltLlBfoldMachine;
use App\Models\VacuumMotor;
use App\Models\VacuumMotorInstallation;
use App\Models\VacuumMotorPm;
use App\Models\VacuumPart;
use App\Models\VacuumPmChecklistArchive;
use App\Models\VacuumPmChecklistItem;
use App\Models\VacuumPmChecklistResult;
use App\Concerns\ExportsSpreadsheet;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class ReliabilityMasterDataController extends Controller
{
    use ExportsSpreadsheet;

    public function checklistIndex(Request $request): View
    {
        $request->merge(['tab' => 'checklist']);

        return $this->index($request);
    }

    public function index(Request $request): View
    {
        $tab = $request->string('tab', 'motors')->toString();
        $retentionDays = VacuumMotorPm::checklistRetentionDays();
        $cutoffDate = now()->subDays($retentionDays);

        $checklistItems = VacuumPmChecklistItem::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $parts = VacuumPart::query()
            ->orderBy('part_name')
            ->get();

        $motors = VacuumMotor::query()
            ->orderByRaw("CASE WHEN status = 'RUNNING' THEN 0 WHEN status = 'OFF' THEN 1 ELSE 2 END")
            ->orderBy('motor_no')
            ->get();

        $expiredUnarchivedCount = VacuumPmChecklistResult::query()
            ->whereNull('archived_at')
            ->where('created_at', '<', $cutoffDate)
            ->distinct('pm_record_id')
            ->count('pm_record_id');

        $archivedDeletableCount = VacuumPmChecklistResult::query()
            ->whereNotNull('archived_at')
            ->where('created_at', '<', $cutoffDate)
            ->count();

        $archives = VacuumPmChecklistArchive::query()
            ->orderByDesc('archived_at')
            ->limit(50)
            ->get();

        return view('reliability.master-data.index', [
            'tab' => $tab,
            'motors' => $motors,
            'motorImportPreview' => $request->session()->get('motor_import_preview'),
            'checklistItems' => $checklistItems,
            'parts' => $parts,
            'retentionDays' => $retentionDays,
            'expiredUnarchivedCount' => $expiredUnarchivedCount,
            'archivedDeletableCount' => $archivedDeletableCount,
            'archives' => $archives,
            'beltLlBfoldMachines' => $tab === 'belt-bfold'
                ? BeltLlBfoldMachine::query()->orderBy('machine_no')->get()
                : collect(),
            'beltLlBfoldItems' => $tab === 'belt-bfold'
                ? BeltLlBfoldInspectionItem::query()->orderBy('sort_order')->orderBy('id')->get()
                : collect(),
            'beltLlBfoldMachineImportPreview' => $tab === 'belt-bfold'
                ? $request->session()->get('belt_bfold_machine_import_preview', [])
                : [],
        ]);
    }

    public function exportChecklist(): StreamedResponse
    {
        $rows = VacuumPmChecklistItem::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (VacuumPmChecklistItem $item) => [
                $item->sort_order,
                $item->section,
                $item->item_name,
                $item->standard,
                $item->has_clean ? 'Ya' : 'Tidak',
                $item->has_check ? 'Ya' : 'Tidak',
                $item->has_lub ? 'Ya' : 'Tidak',
                $item->has_repl ? 'Ya' : 'Tidak',
                $item->is_active ? 'Aktif' : 'Nonaktif',
            ]);

        return $this->streamXlsx(
            'master-checklist-pm-motor-vacuum-'.now()->format('Y-m-d').'.xlsx',
            ['Urutan', 'Pos', 'Item', 'Specification', 'Clean', 'Check', 'Lub.', 'Repl', 'Status'],
            $rows
        );
    }

    public function exportParts(): StreamedResponse
    {
        $rows = VacuumPart::query()
            ->orderBy('part_name')
            ->get()
            ->map(fn (VacuumPart $part) => [
                $part->part_code,
                $part->part_name,
                $part->unit,
                (float) $part->unit_price,
                $part->is_active ? 'Aktif' : 'Nonaktif',
            ]);

        return $this->streamXlsx(
            'master-part-harga-pm-motor-vacuum-'.now()->format('Y-m-d').'.xlsx',
            ['Kode Part', 'Nama Part', 'Unit', 'Unit Price', 'Status'],
            $rows
        );
    }

    public function exportMotors(): StreamedResponse
    {
        $rows = VacuumMotor::query()
            ->orderBy('motor_no')
            ->get()
            ->map(fn (VacuumMotor $motor) => [
                $motor->motor_no,
                $motor->machine_no ?? '-',
                $motor->status,
                $motor->last_pm_date?->format('Y-m-d') ?? '-',
                $motor->status === VacuumMotor::STATUS_OFF ? '-' : ($motor->next_pm_date?->format('Y-m-d') ?? '-'),
            ]);

        return $this->streamXlsx(
            'master-database-motor-vacuum-'.now()->format('Y-m-d').'.xlsx',
            ['No. Motor Vacuum', 'Lokasi Pemasangan', 'Status Motor', 'Last PM Date', 'Next PM Date'],
            $rows
        );
    }

    public function previewMotorImport(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx'],
        ]);

        $rows = (new XlsxReader)
            ->load($request->file('file')->getRealPath())
            ->getActiveSheet()
            ->toArray(null, true, true, false);

        $header = array_map(fn ($cell) => strtolower(trim((string) $cell)), array_shift($rows) ?? []);
        $findCol = function (array $candidates) use ($header): ?int {
            foreach ($candidates as $candidate) {
                $index = array_search(strtolower($candidate), $header, true);
                if ($index !== false) {
                    return $index;
                }
            }

            return null;
        };

        $motorCol = $findCol(['no. motor vacuum', 'no motor vacuum', 'motor_no', 'no. motor', 'no motor']);
        $machineCol = $findCol(['lokasi pemasangan', 'lokasi pemasangan (no. mesin)', 'no. mesin', 'no mesin', 'machine_no', 'lokasi']);
        $statusCol = $findCol(['status motor', 'status']);
        $lastPmCol = $findCol(['last pm date', 'last_pm_date', 'last pm']);
        $nextPmCol = $findCol(['next pm date', 'next_pm_date', 'next pm']);

        if ($motorCol === null || $statusCol === null) {
            return redirect()->route('reliability.master-data.index', ['tab' => 'motors'])
                ->withErrors(['file' => 'Kolom wajib tidak ditemukan. Gunakan: No. Motor Vacuum dan Status Motor.']);
        }

        $seen = [];
        $preview = [];
        $runningMachines = [];

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2;
            $motorNo = trim((string) ($row[$motorCol] ?? ''));
            $status = strtoupper(trim((string) ($row[$statusCol] ?? '')));
            $machineNoRaw = $machineCol === null ? '' : trim((string) ($row[$machineCol] ?? ''));
            $machineNo = in_array($machineNoRaw, ['', '-'], true) ? null : $machineNoRaw;
            $errors = [];

            if ($motorNo === '') {
                $errors[] = 'No. Motor Vacuum kosong.';
            } else {
                $key = strtoupper($motorNo);
                if (isset($seen[$key])) {
                    $errors[] = "Duplikat No. Motor Vacuum pada baris {$seen[$key]} dan {$rowNumber}.";
                } else {
                    $seen[$key] = $rowNumber;
                }
            }

            if (! in_array($status, VacuumMotor::STATUSES, true)) {
                $errors[] = 'Status Motor harus RUNNING, OFF, atau SPARE.';
            }

            $lastPmDate = null;
            $lastPmRaw = $lastPmCol === null ? null : ($row[$lastPmCol] ?? null);
            if ($lastPmRaw !== null && trim((string) $lastPmRaw) !== '' && ! in_array(trim((string) $lastPmRaw), ['-', '0'], true)) {
                try {
                    $lastPmDate = is_numeric($lastPmRaw)
                        ? Carbon::instance(ExcelDate::excelToDateTimeObject((float) $lastPmRaw))->startOfDay()
                        : Carbon::parse((string) $lastPmRaw)->startOfDay();
                } catch (\Throwable) {
                    $errors[] = 'Last PM Date tidak valid.';
                }
            }

            $nextPmDate = null;
            $nextPmRaw = $nextPmCol === null ? null : ($row[$nextPmCol] ?? null);
            if ($nextPmRaw !== null && trim((string) $nextPmRaw) !== '' && ! in_array(trim((string) $nextPmRaw), ['-', '0'], true)) {
                try {
                    $nextPmDate = is_numeric($nextPmRaw)
                        ? Carbon::instance(ExcelDate::excelToDateTimeObject((float) $nextPmRaw))->startOfDay()
                        : Carbon::parse((string) $nextPmRaw)->startOfDay();
                } catch (\Throwable) {
                    $errors[] = 'Next PM Date tidak valid.';
                }
            }

            if ($status === VacuumMotor::STATUS_RUNNING) {
                if ($machineNo === null) {
                    $errors[] = 'Motor RUNNING wajib memiliki Lokasi Pemasangan.';
                } elseif (isset($runningMachines[strtoupper($machineNo)])) {
                    $errors[] = "Lokasi {$machineNo} digunakan oleh lebih dari satu motor pada file.";
                } else {
                    $runningMachines[strtoupper($machineNo)] = $motorNo;
                }

                if ($nextPmDate === null && $lastPmDate !== null) {
                    $nextPmDate = VacuumMotor::calculateNextPmDate($lastPmDate)->startOfDay();
                }
            } elseif ($status === VacuumMotor::STATUS_SPARE) {
                if (! $machineNo || ! preg_match('/^SPARE [1-5]$/i', $machineNo)) {
                    $errors[] = 'Motor SPARE wajib memakai lokasi SPARE 1 sampai SPARE 5.';
                }
                $lastPmDate = null;
                $nextPmDate = null;
            } elseif ($status === VacuumMotor::STATUS_OFF) {
                $machineNo = null;
                $lastPmDate = null;
                $nextPmDate = null;
            }

            $existing = $motorNo !== '' ? VacuumMotor::query()->where('motor_no', $motorNo)->first() : null;
            $action = $existing ? 'PERBARUI' : 'TAMBAH';

            if ($existing && $existing->activePm()->exists()) {
                if ($existing->status !== $status || $existing->machine_no !== $machineNo) {
                    $errors[] = 'Motor memiliki PM aktif. Status dan lokasi tidak boleh diubah sampai PM selesai.';
                }
            }

            if ($existing && $status === VacuumMotor::STATUS_RUNNING && $machineNo !== null) {
                $conflict = VacuumMotor::query()
                    ->where('status', VacuumMotor::STATUS_RUNNING)
                    ->where('machine_no', $machineNo)
                    ->where('id', '!=', $existing->id)
                    ->exists();
                if ($conflict) {
                    $errors[] = "Lokasi {$machineNo} sudah digunakan oleh motor RUNNING lain.";
                }
            }

            $preview[] = [
                'row' => $rowNumber,
                'motor_no' => $motorNo,
                'machine_no' => $machineNo,
                'status' => $status,
                'last_pm_date' => $lastPmDate?->toDateString(),
                'next_pm_date' => $nextPmDate?->toDateString(),
                'action' => $action,
                'errors' => array_values(array_unique($errors)),
            ];
        }

        if (empty($preview)) {
            return redirect()->route('reliability.master-data.index', ['tab' => 'motors'])
                ->withErrors(['file' => 'File tidak memiliki data motor yang dapat diproses.']);
        }

        $request->session()->put('motor_import_preview', $preview);

        return redirect()->route('reliability.master-data.index', ['tab' => 'motors']);
    }

    public function confirmMotorImport(Request $request): RedirectResponse
    {
        $preview = $request->session()->get('motor_import_preview', []);
        if (empty($preview)) {
            return redirect()->route('reliability.master-data.index', ['tab' => 'motors'])
                ->withErrors(['file' => 'Tidak ada preview import yang menunggu konfirmasi.']);
        }

        $invalid = collect($preview)->where(fn ($row) => ! empty($row['errors']));
        if ($invalid->isNotEmpty()) {
            return redirect()->route('reliability.master-data.index', ['tab' => 'motors'])
                ->withErrors(['file' => 'Preview masih memiliki baris tidak valid. Perbaiki file lalu upload kembali.']);
        }

        $created = 0;
        $updated = 0;

        DB::transaction(function () use ($preview, $request, &$created, &$updated) {
            foreach ($preview as $row) {
                $existing = VacuumMotor::query()->where('motor_no', $row['motor_no'])->first();

                if ($existing) {
                    if ($existing->activePm()->exists()
                        && ($existing->status !== $row['status'] || $existing->machine_no !== $row['machine_no'])) {
                        throw ValidationException::withMessages([
                            'file' => "Motor {$row['motor_no']} memiliki PM aktif dan status/lokasi berubah.",
                        ]);
                    }

                    $oldMachine = $existing->machine_no;
                    $existing->update([
                        'machine_no' => $row['machine_no'],
                        'status' => $row['status'],
                        'last_pm_date' => $row['last_pm_date'],
                        'next_pm_date' => $row['next_pm_date'],
                    ]);

                    if ($row['status'] === VacuumMotor::STATUS_RUNNING && $oldMachine !== $row['machine_no']) {
                        VacuumMotorInstallation::query()
                            ->where('motor_id', $existing->id)
                            ->whereNull('removed_at')
                            ->latest('id')
                            ->first()?->update([
                                'removed_at' => now()->toDateString(),
                                'notes' => 'Lokasi diperbarui melalui import Master Database Motor Vacuum',
                            ]);

                        VacuumMotorInstallation::create([
                            'motor_id' => $existing->id,
                            'machine_no' => $row['machine_no'],
                            'installed_at' => $row['last_pm_date'] ?? now()->toDateString(),
                            'action_type' => VacuumMotorInstallation::ACTION_INITIAL,
                            'performed_by' => $request->user()?->id,
                            'notes' => 'Lokasi diperbarui melalui import Master Database Motor Vacuum',
                        ]);
                    }

                    $updated++;
                } else {
                    $motor = VacuumMotor::create([
                        'motor_no' => $row['motor_no'],
                        'machine_no' => $row['machine_no'],
                        'status' => $row['status'],
                        'last_pm_date' => $row['last_pm_date'],
                        'next_pm_date' => $row['next_pm_date'],
                    ]);

                    if ($row['status'] === VacuumMotor::STATUS_RUNNING) {
                        VacuumMotorInstallation::create([
                            'motor_id' => $motor->id,
                            'machine_no' => $row['machine_no'],
                            'installed_at' => $row['last_pm_date'] ?? now()->toDateString(),
                            'action_type' => VacuumMotorInstallation::ACTION_INITIAL,
                            'performed_by' => $request->user()?->id,
                            'notes' => 'Initial import database motor vacuum',
                        ]);
                    }

                    $created++;
                }
            }
        });

        $request->session()->forget('motor_import_preview');

        return redirect()->route('reliability.master-data.index', ['tab' => 'motors'])
            ->with('status', "Import motor vacuum selesai: {$created} data ditambahkan, {$updated} data diperbarui.");
    }

    public function cancelMotorImport(Request $request): RedirectResponse
    {
        $request->session()->forget('motor_import_preview');

        return redirect()->route('reliability.master-data.index', ['tab' => 'motors'])
            ->with('status', 'Preview import dibatalkan. Tidak ada data yang disimpan.');
    }

    public function storeMotor(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'motor_no' => ['required', 'string', 'max:50', 'unique:vacuum_motors,motor_no'],
            'machine_no' => ['nullable', 'string', 'max:50'],
            'status' => ['required', 'string', Rule::in(VacuumMotor::STATUSES)],
            'last_pm_date' => ['nullable', 'date'],
            'next_pm_date' => ['nullable', 'date'],
        ]);

        $motorNo = trim($data['motor_no']);
        $status = $data['status'];
        $machineNo = isset($data['machine_no']) ? trim($data['machine_no']) : null;

        if ($status === VacuumMotor::STATUS_SPARE) {
            if (! $machineNo || ! preg_match('/^SPARE [1-5]$/i', $machineNo)) {
                throw ValidationException::withMessages([
                    'machine_no' => 'Motor SPARE wajib berada pada lokasi SPARE 1 sampai SPARE 5.',
                ]);
            }
            $lastPmDate = null;
            $nextPmDate = null;
        } elseif ($status === VacuumMotor::STATUS_OFF) {
            $lastPmDate = null;
            $nextPmDate = null;
        } else {
            if (! $machineNo) {
                throw ValidationException::withMessages([
                    'machine_no' => 'Motor RUNNING wajib memiliki Lokasi Pemasangan.',
                ]);
            }
            $lastPmDate = ! empty($data['last_pm_date']) ? Carbon::parse($data['last_pm_date'])->startOfDay() : null;
            $nextPmDate = ! empty($data['next_pm_date'])
                ? Carbon::parse($data['next_pm_date'])->startOfDay()
                : ($lastPmDate ? VacuumMotor::calculateNextPmDate($lastPmDate) : null);
        }

        DB::transaction(function () use ($motorNo, $machineNo, $status, $lastPmDate, $nextPmDate, $request) {
            $motor = VacuumMotor::create([
                'motor_no' => $motorNo,
                'machine_no' => $machineNo ?: null,
                'status' => $status,
                'last_pm_date' => $lastPmDate?->toDateString(),
                'next_pm_date' => $nextPmDate?->toDateString(),
            ]);

            if ($machineNo && $status === VacuumMotor::STATUS_RUNNING) {
                VacuumMotorInstallation::create([
                    'motor_id' => $motor->id,
                    'machine_no' => $machineNo,
                    'installed_at' => $lastPmDate?->toDateString() ?? now()->toDateString(),
                    'action_type' => VacuumMotorInstallation::ACTION_INITIAL,
                    'performed_by' => $request->user()?->id,
                    'notes' => 'Initial data from Master Database Motor Vacuum',
                ]);
            }
        });

        return redirect()->route('reliability.master-data.index', ['tab' => 'motors'])
            ->with('status', 'Database motor vacuum berhasil ditambahkan.');
    }

    public function updateMotor(Request $request, VacuumMotor $motor): RedirectResponse
    {
        $data = $request->validate([
            'motor_no' => ['required', 'string', 'max:50', 'unique:vacuum_motors,motor_no,' . $motor->id],
            'machine_no' => ['nullable', 'string', 'max:50'],
            'status' => ['required', 'string', Rule::in(VacuumMotor::STATUSES)],
            'last_pm_date' => ['nullable', 'date'],
            'next_pm_date' => ['nullable', 'date'],
        ]);

        $status = $data['status'];
        $machineNo = isset($data['machine_no']) ? trim($data['machine_no']) : null;

        if ($motor->activePm()->exists() && ($motor->status !== $status || $motor->machine_no !== $machineNo)) {
            throw ValidationException::withMessages([
                'motor_no' => 'Motor memiliki PM aktif. Status dan lokasi tidak dapat diubah melalui Master Data sampai proses PM selesai.',
            ]);
        }

        if ($status === VacuumMotor::STATUS_SPARE) {
            if (! $machineNo || ! preg_match('/^SPARE [1-5]$/i', $machineNo)) {
                throw ValidationException::withMessages([
                    'machine_no' => 'Motor SPARE wajib berada pada lokasi SPARE 1 sampai SPARE 5.',
                ]);
            }
            $lastPmDate = null;
            $nextPmDate = null;
        } elseif ($status === VacuumMotor::STATUS_OFF) {
            $lastPmDate = null;
            $nextPmDate = null;
        } else {
            if (! $machineNo) {
                throw ValidationException::withMessages([
                    'machine_no' => 'Motor RUNNING wajib memiliki Lokasi Pemasangan.',
                ]);
            }
            $lastPmDate = ! empty($data['last_pm_date']) ? Carbon::parse($data['last_pm_date'])->startOfDay() : null;
            $nextPmDate = ! empty($data['next_pm_date'])
                ? Carbon::parse($data['next_pm_date'])->startOfDay()
                : ($lastPmDate ? VacuumMotor::calculateNextPmDate($lastPmDate) : null);
        }

        DB::transaction(function () use ($motor, $data, $status, $machineNo, $lastPmDate, $nextPmDate, $request) {
            $oldMachine = $motor->machine_no;

            $motor->update([
                'motor_no' => trim($data['motor_no']),
                'machine_no' => $machineNo ?: null,
                'status' => $status,
                'last_pm_date' => $lastPmDate?->toDateString(),
                'next_pm_date' => $nextPmDate?->toDateString(),
            ]);

            if ($status === VacuumMotor::STATUS_RUNNING && $oldMachine !== $machineNo) {
                VacuumMotorInstallation::query()
                    ->where('motor_id', $motor->id)
                    ->whereNull('removed_at')
                    ->latest('id')
                    ->first()?->update([
                        'removed_at' => now()->toDateString(),
                        'notes' => 'Lokasi diperbarui melalui Master Database Motor Vacuum',
                    ]);

                VacuumMotorInstallation::create([
                    'motor_id' => $motor->id,
                    'machine_no' => $machineNo,
                    'installed_at' => now()->toDateString(),
                    'order_number' => null,
                    'action_type' => VacuumMotorInstallation::ACTION_INITIAL,
                    'performed_by' => $request->user()?->id,
                    'notes' => 'Lokasi diperbarui melalui Master Database Motor Vacuum',
                ]);
            }
        });

        return redirect()->route('reliability.master-data.index', ['tab' => 'motors'])
            ->with('status', 'Database motor vacuum berhasil diperbarui.');
    }

    public function destroyMotor(VacuumMotor $motor): RedirectResponse
    {
        $hasHistory = $motor->pms()->exists()
            || $motor->removedPms()->exists()
            || $motor->installations()->exists();

        if ($hasHistory) {
            return redirect()->route('reliability.master-data.index', ['tab' => 'motors'])
                ->withErrors(['motor' => 'Motor tidak dapat dihapus karena masih memiliki histori PM atau instalasi. Ubah status menjadi OFF untuk menjaga histori.']);
        }

        $motor->delete();

        return redirect()->route('reliability.master-data.index', ['tab' => 'motors'])
            ->with('status', 'Motor tanpa histori berhasil dihapus.');
    }

    public function storeChecklistItem(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'section' => ['required', 'string', 'max:100'],
            'item_name' => ['required', 'string', 'max:255'],
            'standard' => ['nullable', 'string', 'max:255'],
            'has_clean' => ['nullable', 'boolean'],
            'has_check' => ['nullable', 'boolean'],
            'has_lub' => ['nullable', 'boolean'],
            'has_repl' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $maxOrder = (int) VacuumPmChecklistItem::max('sort_order');

        VacuumPmChecklistItem::create([
            'section' => trim($data['section']),
            'item_name' => trim($data['item_name']),
            'standard' => isset($data['standard']) ? trim($data['standard']) : null,
            'has_clean' => (bool) ($data['has_clean'] ?? false),
            'has_check' => (bool) ($data['has_check'] ?? false),
            'has_lub' => (bool) ($data['has_lub'] ?? false),
            'has_repl' => (bool) ($data['has_repl'] ?? false),
            'sort_order' => $data['sort_order'] ?? ($maxOrder + 1),
            'is_active' => true,
        ]);

        return redirect()->route('reliability.master-data.index', ['tab' => 'checklist'])
            ->with('status', 'Item checklist berhasil ditambahkan.');
    }

    public function updateChecklistItem(Request $request, VacuumPmChecklistItem $item): RedirectResponse
    {
        $data = $request->validate([
            'section' => ['required', 'string', 'max:100'],
            'item_name' => ['required', 'string', 'max:255'],
            'standard' => ['nullable', 'string', 'max:255'],
            'has_clean' => ['nullable', 'boolean'],
            'has_check' => ['nullable', 'boolean'],
            'has_lub' => ['nullable', 'boolean'],
            'has_repl' => ['nullable', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $item->update([
            'section' => trim($data['section']),
            'item_name' => trim($data['item_name']),
            'standard' => isset($data['standard']) ? trim($data['standard']) : null,
            'has_clean' => (bool) ($data['has_clean'] ?? false),
            'has_check' => (bool) ($data['has_check'] ?? false),
            'has_lub' => (bool) ($data['has_lub'] ?? false),
            'has_repl' => (bool) ($data['has_repl'] ?? false),
            'sort_order' => $data['sort_order'],
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);

        return redirect()->route('reliability.master-data.index', ['tab' => 'checklist'])
            ->with('status', 'Item checklist berhasil diperbarui (hanya berlaku untuk transaksi PM berikutnya).');
    }

    public function destroyChecklistItem(VacuumPmChecklistItem $item): RedirectResponse
    {
        // Soft-deactivate if already referenced in historical results, else delete
        if (VacuumPmChecklistResult::where('checklist_item_id', $item->id)->exists()) {
            $item->update(['is_active' => false]);
        } else {
            $item->delete();
        }

        return redirect()->route('reliability.master-data.index', ['tab' => 'checklist'])
            ->with('status', 'Item checklist berhasil dihapus/dinonaktifkan.');
    }

    public function importChecklist(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv,txt'],
        ]);

        $rows = $this->readSpreadsheetRows($request->file('file')->getRealPath(), $request->file('file')->getClientOriginalExtension());
        if (empty($rows)) {
            return redirect()->route('reliability.master-data.index', ['tab' => 'checklist'])
                ->withErrors(['file' => 'File checklist kosong atau tidak terbaca.']);
        }

        $imported = 0;
        $order = 1;
        $currentSection = 'Motor';

        DB::transaction(function () use ($rows, &$imported, &$order, &$currentSection) {
            foreach ($rows as $row) {
                $col0 = trim((string) ($row[0] ?? ''));
                $col1 = trim((string) ($row[1] ?? ''));
                $col2 = trim((string) ($row[2] ?? ''));

                if ($col1 === '' || strtolower($col1) === 'item' || strtolower($col0) === 'pos') {
                    continue;
                }

                // Detect header/footer non-item lines from raw checklist sheet
                if (str_contains(strtolower($col0), 'preventive') || str_contains(strtolower($col1), 'mohon tidak')) {
                    continue;
                }

                if ($col0 !== '') {
                    $currentSection = $col0;
                }

                $hasClean = ! empty(trim((string) ($row[3] ?? '')));
                $hasCheck = ! empty(trim((string) ($row[4] ?? '')));
                $hasLub = ! empty(trim((string) ($row[5] ?? '')));
                $hasRepl = ! empty(trim((string) ($row[6] ?? '')));

                // Support boolean CSV format (1/0) as well as Excel box symbol (□)
                if (is_numeric($row[3] ?? null)) {
                    $hasClean = (bool) ((int) $row[3]);
                    $hasCheck = (bool) ((int) ($row[4] ?? 0));
                    $hasLub = (bool) ((int) ($row[5] ?? 0));
                    $hasRepl = (bool) ((int) ($row[6] ?? 0));
                }

                VacuumPmChecklistItem::updateOrCreate(
                    ['section' => $currentSection, 'item_name' => $col1],
                    [
                        'standard' => $col2 !== '' ? $col2 : null,
                        'has_clean' => $hasClean,
                        'has_check' => $hasCheck,
                        'has_lub' => $hasLub,
                        'has_repl' => $hasRepl,
                        'sort_order' => $order++,
                        'is_active' => true,
                    ]
                );
                $imported++;
            }
        });

        return redirect()->route('reliability.master-data.index', ['tab' => 'checklist'])
            ->with('status', "Berhasil mengimpor {$imported} item checklist PM.");
    }

    public function storePart(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'part_code' => ['nullable', 'string', 'max:50', 'unique:vacuum_parts,part_code'],
            'part_name' => ['required', 'string', 'max:255'],
            'unit' => ['nullable', 'string', 'max:30'],
            'unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        VacuumPart::create([
            'part_code' => ! empty($data['part_code']) ? trim($data['part_code']) : null,
            'part_name' => trim($data['part_name']),
            'unit' => ! empty($data['unit']) ? trim($data['unit']) : null,
            'unit_price' => $data['unit_price'],
            'is_active' => true,
        ]);

        return redirect()->route('reliability.master-data.index', ['tab' => 'parts'])
            ->with('status', 'Master part berhasil ditambahkan.');
    }

    public function updatePart(Request $request, VacuumPart $part): RedirectResponse
    {
        $data = $request->validate([
            'part_code' => ['nullable', 'string', 'max:50', 'unique:vacuum_parts,part_code,' . $part->id],
            'part_name' => ['required', 'string', 'max:255'],
            'unit' => ['nullable', 'string', 'max:30'],
            'unit_price' => ['required', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $part->update([
            'part_code' => ! empty($data['part_code']) ? trim($data['part_code']) : null,
            'part_name' => trim($data['part_name']),
            'unit' => ! empty($data['unit']) ? trim($data['unit']) : null,
            'unit_price' => $data['unit_price'],
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);

        return redirect()->route('reliability.master-data.index', ['tab' => 'parts'])
            ->with('status', 'Master part & harga berhasil diperbarui (harga baru berlaku untuk transaksi berikutnya).');
    }

    public function destroyPart(VacuumPart $part): RedirectResponse
    {
        $part->delete();

        return redirect()->route('reliability.master-data.index', ['tab' => 'parts'])
            ->with('status', 'Part berhasil dihapus dari Master Data.');
    }

    public function importParts(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv,txt'],
        ]);

        $rows = $this->readSpreadsheetRows($request->file('file')->getRealPath(), $request->file('file')->getClientOriginalExtension());
        $header = array_map(fn ($cell) => strtolower(trim((string) $cell)), array_shift($rows) ?? []);

        $findCol = function (array $candidates) use ($header): ?int {
            foreach ($candidates as $cand) {
                $idx = array_search(strtolower($cand), $header, true);
                if ($idx !== false) {
                    return $idx;
                }
            }

            return null;
        };

        $colCode = $findCol(['part code', 'part_code', 'kode part', 'code']);
        $colName = $findCol(['part name', 'part_name', 'nama part', 'name']);
        $colPrice = $findCol(['unit price', 'unit_price', 'harga', 'price']);
        $colUnit = $findCol(['unit', 'satuan']);

        if ($colName === null || $colPrice === null) {
            return redirect()->route('reliability.master-data.index', ['tab' => 'parts'])
                ->withErrors(['file' => 'Format kolom tidak sesuai. Kolom wajib: Part Name, Unit Price (opsional: Part Code, Unit).']);
        }

        $imported = 0;
        DB::transaction(function () use ($rows, $colCode, $colName, $colPrice, $colUnit, &$imported) {
            foreach ($rows as $row) {
                $name = trim((string) ($row[$colName] ?? ''));
                if ($name === '') {
                    continue;
                }

                $code = $colCode !== null ? trim((string) ($row[$colCode] ?? '')) : '';
                $code = $code !== '' ? $code : null;
                $unit = $colUnit !== null ? trim((string) ($row[$colUnit] ?? '')) : '';
                $price = (float) str_replace([',', ' '], ['', ''], (string) ($row[$colPrice] ?? '0'));

                VacuumPart::updateOrCreate(
                    $code ? ['part_code' => $code] : ['part_name' => $name],
                    [
                        'part_name' => $name,
                        'unit' => $unit !== '' ? $unit : null,
                        'unit_price' => $price,
                        'is_active' => true,
                    ]
                );
                $imported++;
            }
        });

        return redirect()->route('reliability.master-data.index', ['tab' => 'parts'])
            ->with('status', "Berhasil mengimpor {$imported} data part & harga.");
    }

    public function updateRetention(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'retention_days' => ['required', 'integer', 'min:1', 'max:3650'],
        ]);

        Setting::set('vacuum_pm_checklist_retention_days', (string) $data['retention_days']);

        return redirect()->route('reliability.master-data.index', ['tab' => 'retention'])
            ->with('status', "Parameter retensi checklist berhasil diperbarui menjadi {$data['retention_days']} hari.");
    }

    public function archiveChecklists(): RedirectResponse
    {
        $retentionDays = VacuumMotorPm::checklistRetentionDays();
        $cutoff = now()->subDays($retentionDays);

        $pmIds = VacuumPmChecklistResult::query()
            ->whereNull('archived_at')
            ->where('created_at', '<', $cutoff)
            ->distinct()
            ->pluck('pm_record_id');

        $archivedCount = 0;
        DB::transaction(function () use ($pmIds, &$archivedCount) {
            $pms = VacuumMotorPm::with(['motor', 'checklistResults.item'])
                ->whereIn('id', $pmIds)
                ->get();

            foreach ($pms as $pm) {
                $snapshot = $pm->checklistResults->map(fn (VacuumPmChecklistResult $r) => [
                    'checklist_item_id' => $r->checklist_item_id,
                    'section' => $r->section_snapshot ?? $r->item?->section,
                    'item_name' => $r->item_name_snapshot ?? $r->item?->item_name,
                    'standard' => $r->standard_snapshot ?? $r->item?->standard,
                    'clean_checked' => $r->clean_checked,
                    'check_checked' => $r->check_checked,
                    'lub_checked' => $r->lub_checked,
                    'repl_checked' => $r->repl_checked,
                    'is_checked' => $r->is_checked,
                    'notes' => $r->notes,
                ])->all();

                VacuumPmChecklistArchive::updateOrCreate(
                    ['pm_record_id' => $pm->id],
                    [
                        'motor_id' => $pm->motor_id,
                        'motor_no' => $pm->motor?->motor_no ?? '-',
                        'order_number' => $pm->order_number,
                        'pm_date' => $pm->pm_completed_date ?? $pm->removal_date,
                        'checklist_snapshot' => $snapshot,
                        'archived_at' => now(),
                        'archived_by' => auth()->id(),
                    ]
                );

                VacuumPmChecklistResult::where('pm_record_id', $pm->id)
                    ->whereNull('archived_at')
                    ->update(['archived_at' => now()]);

                $archivedCount++;
            }
        });

        return redirect()->route('reliability.master-data.index', ['tab' => 'retention'])
            ->with('status', "Berhasil mengarsipkan {$archivedCount} transaksi checklist yang melewati masa retensi ({$retentionDays} hari).");
    }

    public function purgeArchivedChecklists(): RedirectResponse
    {
        $retentionDays = VacuumMotorPm::checklistRetentionDays();
        $cutoff = now()->subDays($retentionDays);

        $deleted = 0;
        DB::transaction(function () use ($cutoff, &$deleted) {
            $pmIds = VacuumPmChecklistResult::query()
                ->whereNotNull('archived_at')
                ->where('created_at', '<', $cutoff)
                ->distinct()
                ->pluck('pm_record_id');

            $deleted = VacuumPmChecklistResult::query()
                ->whereNotNull('archived_at')
                ->where('created_at', '<', $cutoff)
                ->delete();

            VacuumPmChecklistArchive::whereIn('pm_record_id', $pmIds)
                ->whereNull('purged_at')
                ->update(['purged_at' => now()]);
        });

        return redirect()->route('reliability.master-data.index', ['tab' => 'retention'])
            ->with('status', "Berhasil menghapus {$deleted} baris detail checklist yang telah diarsipkan (arsip snapshot tetap tersimpan untuk pemulihan).");
    }

    public function restoreArchive(VacuumPmChecklistArchive $archive): RedirectResponse
    {
        DB::transaction(function () use ($archive) {
            foreach ($archive->checklist_snapshot as $row) {
                if (empty($row['checklist_item_id'])) {
                    continue;
                }

                VacuumPmChecklistResult::updateOrCreate(
                    [
                        'pm_record_id' => $archive->pm_record_id,
                        'checklist_item_id' => (int) $row['checklist_item_id'],
                    ],
                    [
                        'section_snapshot' => $row['section'] ?? null,
                        'item_name_snapshot' => $row['item_name'] ?? null,
                        'standard_snapshot' => $row['standard'] ?? null,
                        'clean_checked' => (bool) ($row['clean_checked'] ?? false),
                        'check_checked' => (bool) ($row['check_checked'] ?? false),
                        'lub_checked' => (bool) ($row['lub_checked'] ?? false),
                        'repl_checked' => (bool) ($row['repl_checked'] ?? false),
                        'is_checked' => (bool) ($row['is_checked'] ?? false),
                        'notes' => $row['notes'] ?? null,
                        'archived_at' => null,
                    ]
                );
            }

            $archive->update(['purged_at' => null]);
        });

        return redirect()->route('reliability.master-data.index', ['tab' => 'retention'])
            ->with('status', "Arsip checklist {$archive->motor_no} ({$archive->order_number}) berhasil dipulihkan.");
    }

    private function readSpreadsheetRows(string $path, string $ext): array
    {
        if (in_array(strtolower($ext), ['csv', 'txt'], true)) {
            $rows = [];
            if (($handle = fopen($path, 'r')) !== false) {
                while (($row = fgetcsv($handle)) !== false) {
                    $rows[] = $row;
                }
                fclose($handle);
            }

            return $rows;
        }

        return (new XlsxReader)->load($path)->getActiveSheet()->toArray(null, true, true, false);
    }
}
