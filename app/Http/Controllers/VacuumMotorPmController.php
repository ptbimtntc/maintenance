<?php

namespace App\Http\Controllers;

use App\Concerns\ExportsSpreadsheet;
use App\Models\VacuumMotor;
use App\Models\VacuumMotorInstallation;
use App\Models\VacuumMotorPm;
use App\Models\VacuumPart;
use App\Models\VacuumPmChecklistItem;
use App\Models\VacuumPmChecklistResult;
use App\Models\VacuumPmPartUsage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VacuumMotorPmController extends Controller
{
    use ExportsSpreadsheet;

    public function index(Request $request): View
    {
        $this->authorize('viewAny', VacuumMotor::class);

        $filters = [
            'status' => $request->string('status')->toString(),
            'pm_status' => $request->string('pm_status')->toString(),
            'motor_no' => trim($request->string('motor_no')->toString()),
            'machine_no' => trim($request->string('machine_no')->toString()),
            'period_from' => $request->string('period_from')->toString(),
            'period_to' => $request->string('period_to')->toString(),
        ];

        $allMotors = VacuumMotor::query()->get();

        $today = now()->startOfDay();

        $summary = [
            'total' => $allMotors->count(),
            'running' => $allMotors->where('status', VacuumMotor::STATUS_RUNNING)->count(),
            'off' => $allMotors->where('status', VacuumMotor::STATUS_OFF)->count(),
            'spare' => $allMotors->where('status', VacuumMotor::STATUS_SPARE)->count(),
            'pm_hold' => 0,
            'pm_open' => 0,
            'pm_miss' => 0,
        ];

        foreach ($allMotors as $m) {
            $pmStatus = $m->pmStatus($today);
            match ($pmStatus) {
                VacuumMotor::PM_HOLD => $summary['pm_hold']++,
                VacuumMotor::PM_OPEN => $summary['pm_open']++,
                VacuumMotor::PM_MISS => $summary['pm_miss']++,
                default => null,
            };
        }

        $filtered = $allMotors->filter(function (VacuumMotor $m) use ($filters, $today) {
            if ($filters['status'] !== '' && $m->status !== $filters['status']) {
                return false;
            }
            if ($filters['pm_status'] !== '' && $m->pmStatus($today) !== $filters['pm_status']) {
                return false;
            }
            if ($filters['motor_no'] !== '' && stripos($m->motor_no, $filters['motor_no']) === false) {
                return false;
            }
            if ($filters['machine_no'] !== '' && stripos((string) $m->machine_no, $filters['machine_no']) === false) {
                return false;
            }
            if ($filters['period_from'] !== '') {
                if (! $m->next_pm_date || $m->next_pm_date->lt(Carbon::parse($filters['period_from'])->startOfDay())) {
                    return false;
                }
            }
            if ($filters['period_to'] !== '') {
                if (! $m->next_pm_date || $m->next_pm_date->gt(Carbon::parse($filters['period_to'])->endOfDay())) {
                    return false;
                }
            }

            return true;
        })->sort(function (VacuumMotor $a, VacuumMotor $b) use ($today) {
            $bottomStatuses = [VacuumMotor::STATUS_OFF, VacuumMotor::STATUS_SPARE];

            $aBottom = in_array($a->status, $bottomStatuses, true);
            $bBottom = in_array($b->status, $bottomStatuses, true);

            if ($aBottom !== $bBottom) {
                return $aBottom ? 1 : -1;
            }

            if ($aBottom && $bBottom) {
                return strnatcasecmp($a->motor_no, $b->motor_no);
            }

            $aMiss = $a->status === VacuumMotor::STATUS_RUNNING
                && $a->pmStatus($today) === VacuumMotor::PM_MISS;
            $bMiss = $b->status === VacuumMotor::STATUS_RUNNING
                && $b->pmStatus($today) === VacuumMotor::PM_MISS;

            if ($aMiss !== $bMiss) {
                return $aMiss ? -1 : 1;
            }

            $aRemaining = $a->remainingDays($today);
            $bRemaining = $b->remainingDays($today);
            $aRemaining = $aRemaining ?? PHP_INT_MAX;
            $bRemaining = $bRemaining ?? PHP_INT_MAX;

            if ($aRemaining !== $bRemaining) {
                return $aRemaining <=> $bRemaining;
            }

            return strnatcasecmp($a->motor_no, $b->motor_no);
        })->values();

        return view('reliability.pm-motor-vacuum.index', [
            'motors' => $filtered,
            'summary' => $summary,
            'filters' => $filters,
            'today' => $today,
        ]);
    }

    public function show(VacuumMotor $vacuumMotor): View
    {
        $this->authorize('viewAny', VacuumMotor::class);

        $vacuumMotor->load([
            'pms.replacementMotor',
            'pms.removedMotor',
            'pms.technician',
            'pms.checklistResults.item',
            'pms.partUsages',
            'installations.replacedByMotor',
            'installations.performer',
        ]);

        $activeSpareMotorIds = VacuumMotorPm::query()
            ->where('status', VacuumMotorPm::STATUS_IN_PROGRESS)
            ->whereNotNull('motor_id')
            ->pluck('motor_id');

        $spareMotors = VacuumMotor::query()
            ->where('vacuum_motors.status', VacuumMotor::STATUS_SPARE)
            ->whereNotIn('vacuum_motors.id', $activeSpareMotorIds)
            ->where('vacuum_motors.id', '!=', $vacuumMotor->id)
            ->orderBy('vacuum_motors.motor_no')
            ->get();

        $checklistItems = VacuumPmChecklistItem::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $parts = VacuumPart::query()
            ->where('is_active', true)
            ->orderBy('part_name')
            ->get();

        $motorPms = VacuumMotorPm::query()
            ->with(['motor', 'removedMotor', 'replacementMotor', 'technician', 'checklistResults.item', 'partUsages'])
            ->where(function ($query) use ($vacuumMotor) {
                $query->where('motor_id', $vacuumMotor->id)
                    ->orWhere('removed_motor_id', $vacuumMotor->id)
                    ->orWhere('replacement_motor_id', $vacuumMotor->id);
            })
            ->orderByDesc('id')
            ->get();

        $activePm = $motorPms->first(fn (VacuumMotorPm $pm) => $pm->status === VacuumMotorPm::STATUS_IN_PROGRESS);
        $latestPm = $motorPms->first();

        return view('reliability.pm-motor-vacuum.show', [
            'motor' => $vacuumMotor,
            'motorPms' => $motorPms,
            'activePm' => $activePm,
            'awaitingReinstallPm' => $latestPm
                && $latestPm->status === VacuumMotorPm::STATUS_COMPLETED
                && $latestPm->reinstall_date === null
                    ? $latestPm
                    : null,
            'spareMotors' => $spareMotors,
            'checklistItems' => $checklistItems,
            'parts' => $parts,
            'today' => now()->startOfDay(),
        ]);
    }

    public function storeSwap(Request $request, VacuumMotor $vacuumMotor): RedirectResponse
    {
        $this->authorize('performPm', $vacuumMotor);

        $data = $request->validate([
            'removal_date' => ['required', 'date'],
            'replacement_motor_id' => ['required', 'integer', 'exists:vacuum_motors,id'],
            'replacement_install_date' => ['required', 'date'],
            'transaction_type' => ['nullable', 'string', 'in:PM,EMERGENCY'],
            'order_number' => ['required', 'string'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $isEmergency = ($data['transaction_type'] ?? VacuumMotorPm::TRANSACTION_PM) === VacuumMotorPm::TRANSACTION_EMERGENCY;
        if ($isEmergency) {
            if (! preg_match('/^\d{1,10}$/', trim($data['order_number']))) {
                throw ValidationException::withMessages([
                    'order_number' => 'Order Number emergency maksimal 10 digit angka.',
                ]);
            }
        } elseif (! preg_match('/^\d{8}$/', trim($data['order_number']))) {
            throw ValidationException::withMessages([
                'order_number' => 'Order Number PM harus tepat 8 digit angka.',
            ]);
        }

        if ($vacuumMotor->status === VacuumMotor::STATUS_OFF) {
            throw ValidationException::withMessages([
                'motor' => 'Motor berstatus OFF tidak dapat diproses PM.',
            ]);
        }

        $pmStatus = $vacuumMotor->pmStatus();
        if ($isEmergency && $pmStatus !== VacuumMotor::PM_HOLD) {
            throw ValidationException::withMessages([
                'motor' => 'Emergency Motor Replacement hanya dapat digunakan pada status HOLD.',
            ]);
        }

        if (! $isEmergency && ! $vacuumMotor->isPmActionable()) {
            throw ValidationException::withMessages([
                'motor' => 'Motor belum memasuki periode PM (status harus OPEN atau MISS).',
            ]);
        }

        $oldHasActivePm = VacuumMotorPm::query()
            ->where('status', VacuumMotorPm::STATUS_IN_PROGRESS)
            ->where(function ($query) use ($vacuumMotor) {
                $query->where('motor_id', $vacuumMotor->id)
                    ->orWhere('removed_motor_id', $vacuumMotor->id)
                    ->orWhere('replacement_motor_id', $vacuumMotor->id);
            })
            ->exists();

        if ($oldHasActivePm) {
            throw ValidationException::withMessages([
                'motor' => 'Motor ini masih memiliki proses PM yang sedang berjalan.',
            ]);
        }

        $cancelSnapshot = null;
        $pmId = null;
        DB::transaction(function () use ($request, $vacuumMotor, $data, $isEmergency, &$cancelSnapshot, &$pmId) {
            /** @var VacuumMotor $oldMotor */
            $oldMotor = VacuumMotor::query()->lockForUpdate()->findOrFail($vacuumMotor->id);
            /** @var VacuumMotor $spareMotor */
            $spareMotor = VacuumMotor::query()->lockForUpdate()->findOrFail($data['replacement_motor_id']);

            if ($spareMotor->id === $oldMotor->id) {
                throw ValidationException::withMessages([
                    'replacement_motor_id' => 'Motor pengganti tidak boleh sama dengan motor yang dilepas.',
                ]);
            }

            if ($spareMotor->status !== VacuumMotor::STATUS_SPARE) {
                throw ValidationException::withMessages([
                    'replacement_motor_id' => 'Motor yang dipilih sebagai pengganti harus berstatus SPARE.',
                ]);
            }

            $spareHasActivePm = VacuumMotorPm::query()
                ->where('status', VacuumMotorPm::STATUS_IN_PROGRESS)
                ->where(function ($query) use ($spareMotor) {
                    $query->where('motor_id', $spareMotor->id)
                        ->orWhere('removed_motor_id', $spareMotor->id)
                        ->orWhere('replacement_motor_id', $spareMotor->id);
                })
                ->exists();

            if ($spareHasActivePm) {
                throw ValidationException::withMessages([
                    'replacement_motor_id' => "Motor {$spareMotor->motor_no} sedang menjalani PM di workshop.",
                ]);
            }

            $originMachine = $oldMotor->machine_no;
            if (empty($originMachine)) {
                throw ValidationException::withMessages([
                    'motor' => 'No. Mesin asal tidak ditemukan pada motor ini.',
                ]);
            }

            // Ensure no other RUNNING motor is already active on the origin machine
            $conflicting = VacuumMotor::query()
                ->where('machine_no', $originMachine)
                ->where('status', VacuumMotor::STATUS_RUNNING)
                ->where('id', '!=', $oldMotor->id)
                ->exists();

            if ($conflicting) {
                throw ValidationException::withMessages([
                    'motor' => "Mesin {$originMachine} sudah memiliki motor aktif lain.",
                ]);
            }

            $cancelSnapshot = [
                'old_motor' => [
                    'status' => $oldMotor->status,
                    'machine_no' => $oldMotor->machine_no,
                    'last_pm_date' => $oldMotor->last_pm_date?->toDateString(),
                    'next_pm_date' => $oldMotor->next_pm_date?->toDateString(),
                ],
                'spare_motor' => [
                    'status' => $spareMotor->status,
                    'machine_no' => $spareMotor->machine_no,
                    'last_pm_date' => $spareMotor->last_pm_date?->toDateString(),
                    'next_pm_date' => $spareMotor->next_pm_date?->toDateString(),
                ],
                'active_installation' => null,
                'created_removal_installation_id' => null,
                'created_spare_installation_id' => null,
            ];

            // 1. Create PM record owned by the spare motor installed in the machine.
            $pm = VacuumMotorPm::create([
                'motor_id' => $spareMotor->id,
                'removed_motor_id' => $oldMotor->id,
                'origin_machine_no' => $originMachine,
                'replacement_motor_id' => $spareMotor->id,
                'order_number' => trim($data['order_number']),
                'removal_date' => $data['removal_date'],
                'replacement_install_date' => $data['replacement_install_date'],
                'reinstall_date' => $data['replacement_install_date'],
                'reinstall_machine_no' => $originMachine,
                'target_pm_date' => $isEmergency ? null : $oldMotor->next_pm_date,
                'pm_result_status' => $isEmergency ? VacuumMotor::PM_HOLD : null,
                'status' => VacuumMotorPm::STATUS_IN_PROGRESS,
                'transaction_type' => $isEmergency ? VacuumMotorPm::TRANSACTION_EMERGENCY : VacuumMotorPm::TRANSACTION_PM,
                'technician_id' => $request->user()?->id,
                'technician_name' => $request->user()?->name,
                'notes' => $data['notes'] ?? null,
            ]);
            $pmId = $pm->id;

            // 2. Close active installation record of old motor if exists
            $activeInstall = VacuumMotorInstallation::query()
                ->where('motor_id', $oldMotor->id)
                ->where('machine_no', $originMachine)
                ->whereNull('removed_at')
                ->latest('id')
                ->first();

            if ($activeInstall) {
                $cancelSnapshot['active_installation'] = [
                    'id' => $activeInstall->id,
                    'removed_at' => $activeInstall->removed_at?->toDateString(),
                    'replaced_by_motor_id' => $activeInstall->replaced_by_motor_id,
                    'pm_record_id' => $activeInstall->pm_record_id,
                    'order_number' => $activeInstall->order_number,
                    'action_type' => $activeInstall->action_type,
                    'performed_by' => $activeInstall->performed_by,
                    'notes' => $activeInstall->notes,
                ];
                $activeInstall->update([
                    'removed_at' => $data['removal_date'],
                    'replaced_by_motor_id' => $spareMotor->id,
                    'pm_record_id' => $pm->id,
                    'order_number' => trim($data['order_number']),
                    'action_type' => $isEmergency
                        ? VacuumMotorInstallation::ACTION_EMERGENCY_REMOVAL
                        : VacuumMotorInstallation::ACTION_PM_REMOVAL,
                ]);
            } else {
                $createdRemovalInstall = VacuumMotorInstallation::create([
                    'motor_id' => $oldMotor->id,
                    'machine_no' => $originMachine,
                    'installed_at' => $oldMotor->last_pm_date ?? $data['removal_date'],
                    'removed_at' => $data['removal_date'],
                    'order_number' => trim($data['order_number']),
                    'replaced_by_motor_id' => $spareMotor->id,
                    'pm_record_id' => $pm->id,
                    'action_type' => $isEmergency
                        ? VacuumMotorInstallation::ACTION_EMERGENCY_REMOVAL
                        : VacuumMotorInstallation::ACTION_PM_REMOVAL,
                    'performed_by' => $request->user()?->id,
                ]);
                $cancelSnapshot['created_removal_installation_id'] = $createdRemovalInstall->id;
            }

            $spareSlot = trim((string) $spareMotor->machine_no);
            if (! preg_match('/^SPARE [1-5]$/i', $spareSlot)) {
                throw ValidationException::withMessages([
                    'replacement_motor_id' => 'Motor SPARE harus memiliki lokasi slot SPARE 1 sampai SPARE 5.',
                ]);
            }

            // 3. Released motor keeps its installation history but becomes a slot-based SPARE.
            $oldMotor->update([
                'status' => VacuumMotor::STATUS_SPARE,
                'machine_no' => $spareSlot,
                'last_pm_date' => null,
                'next_pm_date' => null,
            ]);

            // 4. Replacement spare becomes RUNNING at the fixed machine location.
            $spareInstallDate = $isEmergency
                ? Carbon::parse($data['replacement_install_date'])
                : ($spareMotor->last_pm_date
                    ? null
                    : Carbon::parse($data['replacement_install_date']));

            $spareMotor->update([
                'status' => VacuumMotor::STATUS_RUNNING,
                'machine_no' => $originMachine,
                'last_pm_date' => $spareInstallDate?->toDateString() ?? $spareMotor->last_pm_date?->toDateString(),
                'next_pm_date' => $spareInstallDate
                    ? VacuumMotor::calculateNextPmDate($spareInstallDate)->toDateString()
                    : $spareMotor->next_pm_date?->toDateString(),
            ]);

            // 5. Log installation history for the spare motor
            $createdSpareInstall = VacuumMotorInstallation::create([
                'motor_id' => $spareMotor->id,
                'machine_no' => $originMachine,
                'installed_at' => $data['replacement_install_date'],
                'order_number' => trim($data['order_number']),
                'pm_record_id' => $pm->id,
                'action_type' => $isEmergency
                    ? VacuumMotorInstallation::ACTION_EMERGENCY_INSTALL
                    : VacuumMotorInstallation::ACTION_SPARE_INSTALL,
                'performed_by' => $request->user()?->id,
                'notes' => $isEmergency
                    ? "Emergency replacement menggantikan {$oldMotor->motor_no}"
                    : "Menggantikan {$oldMotor->motor_no} untuk PM",
            ]);
            $cancelSnapshot['created_spare_installation_id'] = $createdSpareInstall->id;
        });

        if ($pmId !== null && $cancelSnapshot !== null) {
            $request->session()->put('vacuum_pm_cancel_snapshot_'.$pmId, $cancelSnapshot);
        }

        return redirect()
            ->route('reliability.pm-motor-vacuum.show', $vacuumMotor)
            ->with('status', 'Proses pertukaran motor dan pencatatan PM berhasil disimpan.');
    }

    public function cancelSwap(Request $request, VacuumMotor $vacuumMotor, VacuumMotorPm $pm): RedirectResponse
    {
        $this->authorize('performPm', $vacuumMotor);
        abort_unless(
            $pm->motor_id === $vacuumMotor->id
            || $pm->removed_motor_id === $vacuumMotor->id
            || $pm->replacement_motor_id === $vacuumMotor->id,
            404
        );

        if ($pm->status !== VacuumMotorPm::STATUS_IN_PROGRESS) {
            throw ValidationException::withMessages([
                'pm' => 'PM yang sudah selesai tidak dapat dibatalkan.',
            ]);
        }

        $snapshot = $request->session()->get('vacuum_pm_cancel_snapshot_'.$pm->id);
        if (! is_array($snapshot)
            || ! isset($snapshot['old_motor'])
            || ! isset($snapshot['spare_motor'])) {
            throw ValidationException::withMessages([
                'pm' => 'Data pembatalan tidak tersedia. Pertukaran tidak dibatalkan untuk menjaga konsistensi motor.',
            ]);
        }

        DB::transaction(function () use ($pm, $snapshot) {
            $pm = VacuumMotorPm::query()->lockForUpdate()->findOrFail($pm->id);
            if ($pm->status !== VacuumMotorPm::STATUS_IN_PROGRESS) {
                throw ValidationException::withMessages([
                    'pm' => 'PM yang sudah selesai tidak dapat dibatalkan.',
                ]);
            }

            $activeInstallation = $snapshot['active_installation'] ?? null;
            if (is_array($activeInstallation) && isset($activeInstallation['id'])) {
                $installation = VacuumMotorInstallation::query()
                    ->lockForUpdate()
                    ->find($activeInstallation['id']);
                if ($installation) {
                    $installation->update([
                        'removed_at' => $activeInstallation['removed_at'],
                        'replaced_by_motor_id' => $activeInstallation['replaced_by_motor_id'],
                        'pm_record_id' => $activeInstallation['pm_record_id'],
                        'order_number' => $activeInstallation['order_number'],
                        'action_type' => $activeInstallation['action_type'],
                        'performed_by' => $activeInstallation['performed_by'],
                        'notes' => $activeInstallation['notes'],
                    ]);
                }
            }

            $createdRemovalInstallationId = $snapshot['created_removal_installation_id'] ?? null;
            if ($createdRemovalInstallationId) {
                VacuumMotorInstallation::whereKey($createdRemovalInstallationId)->delete();
            }

            $createdSpareInstallationId = $snapshot['created_spare_installation_id'] ?? null;
            if ($createdSpareInstallationId) {
                VacuumMotorInstallation::whereKey($createdSpareInstallationId)->delete();
            }

            $oldSnapshot = $snapshot['old_motor'];
            $oldMotor = VacuumMotor::query()->lockForUpdate()->find($pm->removed_motor_id);
            if ($oldMotor) {
                $oldMotor->update([
                    'status' => $oldSnapshot['status'],
                    'machine_no' => $oldSnapshot['machine_no'],
                    'last_pm_date' => $oldSnapshot['last_pm_date'],
                    'next_pm_date' => $oldSnapshot['next_pm_date'],
                ]);
            }

            $spareSnapshot = $snapshot['spare_motor'];
            $spareMotor = VacuumMotor::query()->lockForUpdate()->find($pm->motor_id);
            if ($spareMotor) {
                $spareMotor->update([
                    'status' => $spareSnapshot['status'],
                    'machine_no' => $spareSnapshot['machine_no'],
                    'last_pm_date' => $spareSnapshot['last_pm_date'],
                    'next_pm_date' => $spareSnapshot['next_pm_date'],
                ]);
            }

            $pm->delete();
        });

        $request->session()->forget('vacuum_pm_cancel_snapshot_'.$pm->id);

        return redirect()
            ->route('reliability.pm-motor-vacuum.show', $vacuumMotor)
            ->with('status', 'Pertukaran PM dibatalkan. Status dan jadwal motor dikembalikan ke kondisi sebelum pertukaran.');
    }

    public function completePm(Request $request, VacuumMotor $vacuumMotor, VacuumMotorPm $pm): RedirectResponse
    {
        $this->authorize('performPm', $vacuumMotor);
        abort_unless(
            $pm->motor_id === $vacuumMotor->id
            || $pm->removed_motor_id === $vacuumMotor->id
            || $pm->replacement_motor_id === $vacuumMotor->id,
            404
        );

        $data = $request->validate([
            'pm_completed_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'checklist_comment' => ['nullable', 'string', 'max:2000'],
            'pressure_before_mbar' => ['nullable', 'string', 'max:50'],
            'pressure_after_mbar' => ['nullable', 'string', 'max:50'],
            'motor_rotation_ok' => ['nullable', 'string', 'max:50'],
            'checklist' => ['nullable', 'array'],
            'checklist.*.is_checked' => ['nullable', 'boolean'],
            'checklist.*.clean_checked' => ['nullable', 'boolean'],
            'checklist.*.check_checked' => ['nullable', 'boolean'],
            'checklist.*.lub_checked' => ['nullable', 'boolean'],
            'checklist.*.repl_checked' => ['nullable', 'boolean'],
            'checklist.*.inspection_result' => ['nullable', 'string', 'max:500'],
            'checklist.*.notes' => ['nullable', 'string', 'max:500'],
            'parts' => ['nullable', 'array'],
            'parts.*.part_id' => ['nullable', 'integer', 'exists:vacuum_parts,id'],
            'parts.*.quantity' => ['nullable', 'numeric', 'min:0.01'],
        ]);

        if ($pm->status === VacuumMotorPm::STATUS_COMPLETED) {
            throw ValidationException::withMessages([
                'pm' => 'PM ini sudah berstatus selesai.',
            ]);
        }

        $activeItems = VacuumPmChecklistItem::query()->where('is_active', true)->orderBy('sort_order')->get();
        if ($activeItems->isNotEmpty()) {
            $submittedChecklist = $data['checklist'] ?? [];
            foreach ($activeItems as $item) {
                $row = $submittedChecklist[$item->id] ?? [];
                $anyChecked = (bool) ($row['clean_checked'] ?? false)
                    || (bool) ($row['check_checked'] ?? false)
                    || (bool) ($row['lub_checked'] ?? false)
                    || (bool) ($row['repl_checked'] ?? false)
                    || (bool) ($row['is_checked'] ?? false);
                if (! $anyChecked) {
                    throw ValidationException::withMessages([
                        'checklist' => "Checklist belum lengkap: item '{$item->item_name}' ({$item->section}) wajib dicentang sebelum transaksi PM diselesaikan.",
                    ]);
                }
            }
        }

        DB::transaction(function () use ($pm, $data, $activeItems) {
            $completedDate = Carbon::parse($data['pm_completed_date']);
            $resultStatus = VacuumMotorPm::determineResultStatus($completedDate, $pm->target_pm_date);

            $pm->update([
                'pm_completed_date' => $completedDate->toDateString(),
                'pm_result_status' => $resultStatus,
                'status' => VacuumMotorPm::STATUS_COMPLETED,
                'notes' => $data['notes'] ?? $pm->notes,
                'checklist_comment' => $data['checklist_comment'] ?? null,
                'pressure_before_mbar' => $data['pressure_before_mbar'] ?? null,
                'pressure_after_mbar' => $data['pressure_after_mbar'] ?? null,
                'motor_rotation_ok' => $data['motor_rotation_ok'] ?? null,
            ]);

            $installedMotor = $pm->motor()->lockForUpdate()->first();
            if ($installedMotor) {
                $installedMotor->update([
                    'status' => VacuumMotor::STATUS_RUNNING,
                    'machine_no' => $pm->origin_machine_no,
                    'last_pm_date' => $completedDate->toDateString(),
                    'next_pm_date' => VacuumMotor::calculateNextPmDate($completedDate)->toDateString(),
                ]);
            }

            $itemsById = $activeItems->keyBy('id');
            if (! empty($data['checklist'])) {
                foreach ($data['checklist'] as $itemId => $row) {
                    $masterItem = $itemsById->get((int) $itemId);
                    if (! $masterItem) {
                        continue;
                    }
                    $clean = (bool) ($row['clean_checked'] ?? false);
                    $check = (bool) ($row['check_checked'] ?? false);
                    $lub = (bool) ($row['lub_checked'] ?? false);
                    $repl = (bool) ($row['repl_checked'] ?? false);
                    $isChecked = $clean || $check || $lub || $repl || (bool) ($row['is_checked'] ?? false);

                    VacuumPmChecklistResult::updateOrCreate(
                        ['pm_record_id' => $pm->id, 'checklist_item_id' => (int) $itemId],
                        [
                            'section_snapshot' => $masterItem?->section,
                            'item_name_snapshot' => $masterItem?->item_name,
                            'standard_snapshot' => $masterItem?->standard,
                            'is_checked' => $isChecked,
                            'clean_checked' => $clean,
                            'check_checked' => $check,
                            'lub_checked' => $lub,
                            'repl_checked' => $repl,
                            'inspection_result' => $row['inspection_result'] ?? null,
                            'notes' => $row['notes'] ?? null,
                        ]
                    );
                }
            }

            if (! empty($data['parts'])) {
                VacuumPmPartUsage::where('pm_record_id', $pm->id)->delete();
                foreach ($data['parts'] as $partRow) {
                    if (empty($partRow['part_id']) || empty($partRow['quantity'])) {
                        continue;
                    }
                    $part = VacuumPart::find($partRow['part_id']);
                    if (! $part) {
                        continue;
                    }
                    $qty = (float) $partRow['quantity'];
                    $price = (float) $part->unit_price;
                    VacuumPmPartUsage::create([
                        'pm_record_id' => $pm->id,
                        'part_id' => $part->id,
                        'part_code' => $part->part_code,
                        'part_name' => $part->part_name,
                        'quantity' => $qty,
                        'unit_price' => $price,
                        'subtotal' => round($qty * $price, 2),
                    ]);
                }
            }
        });

        return redirect()
            ->route('reliability.pm-motor-vacuum.show', $vacuumMotor)
            ->with('status', 'Pengerjaan PM di workshop berhasil diselesaikan.');
    }

    public function reinstall(Request $request, VacuumMotor $vacuumMotor, VacuumMotorPm $pm): RedirectResponse
    {
        $this->authorize('performPm', $vacuumMotor);
        abort_unless(
            $pm->motor_id === $vacuumMotor->id
            || $pm->removed_motor_id === $vacuumMotor->id,
            404
        );

        if ($pm->removed_motor_id !== null && $pm->motor_id !== $pm->removed_motor_id) {
            throw ValidationException::withMessages([
                'pm' => 'Motor spare pengganti sudah terinstal pada saat pertukaran. Instalasi ulang tidak diperlukan.',
            ]);
        }

        $data = $request->validate([
            'reinstall_date' => ['required', 'date'],
        ]);

        if ($pm->status !== VacuumMotorPm::STATUS_COMPLETED) {
            throw ValidationException::withMessages([
                'pm' => 'PM harus diselesaikan terlebih dahulu sebelum motor diinstal ke mesin.',
            ]);
        }

        if ($pm->reinstall_date !== null) {
            throw ValidationException::withMessages([
                'pm' => 'Instalasi pasca-PM untuk record ini sudah dicatat.',
            ]);
        }

        $machineNo = $vacuumMotor->machine_no
            ?: $pm->origin_machine_no
            ?: $pm->reinstall_machine_no;

        if (! $machineNo) {
            throw ValidationException::withMessages([
                'pm' => 'No. Mesin asal tidak dapat ditentukan. Pertahankan motor pada No. Mesin yang sudah tercatat.',
            ]);
        }

        DB::transaction(function () use ($request, $vacuumMotor, $pm, $machineNo, $data) {
            /** @var VacuumMotor $motor */
            $motor = VacuumMotor::query()->lockForUpdate()->findOrFail($vacuumMotor->id);

            $conflicting = VacuumMotor::query()
                ->where('machine_no', $machineNo)
                ->where('status', VacuumMotor::STATUS_RUNNING)
                ->where('id', '!=', $motor->id)
                ->exists();

            if ($conflicting) {
                throw ValidationException::withMessages([
                    'reinstall_machine_no' => "Mesin {$machineNo} sudah memiliki motor RUNNING aktif.",
                ]);
            }

            $reinstallDate = Carbon::parse($data['reinstall_date']);
            $nextPmDate = VacuumMotor::calculateNextPmDate($reinstallDate);

            $pm->update([
                'reinstall_date' => $reinstallDate->toDateString(),
                'reinstall_machine_no' => $machineNo,
            ]);

            $motor->update([
                'status' => VacuumMotor::STATUS_RUNNING,
                'machine_no' => $machineNo,
                'last_pm_date' => $reinstallDate->toDateString(),
                'next_pm_date' => $nextPmDate->toDateString(),
            ]);

            VacuumMotorInstallation::create([
                'motor_id' => $motor->id,
                'machine_no' => $machineNo,
                'installed_at' => $reinstallDate->toDateString(),
                'order_number' => $pm->order_number,
                'pm_record_id' => $pm->id,
                'action_type' => VacuumMotorInstallation::ACTION_POST_PM_INSTALL,
                'performed_by' => $request->user()?->id,
                'notes' => 'Instalasi pasca-PM selesai (cycle 30 minggu dimulai)',
            ]);
        });

        return redirect()
            ->route('reliability.pm-motor-vacuum.show', $vacuumMotor)
            ->with('status', 'Motor berhasil diinstal kembali dan Next PM Date (30 minggu) telah diperbarui.');
    }

    public function history(Request $request): View
    {
        $this->authorize('viewAny', VacuumMotor::class);

        $filters = [
            'motor_no' => trim($request->string('motor_no')->toString()),
            'machine_no' => trim($request->string('machine_no')->toString()),
            'order_number' => trim($request->string('order_number')->toString()),
            'pm_result_status' => $request->string('pm_result_status')->toString(),
        ];

        $pms = VacuumMotorPm::query()
            ->with(['motor', 'removedMotor', 'replacementMotor', 'technician', 'partUsages'])
            ->when($filters['motor_no'], fn ($q, $v) => $q->where(function ($pms) use ($v) {
                $pms->whereHas('motor', fn ($m) => $m->where('motor_no', 'like', "%{$v}%"))
                    ->orWhereHas('removedMotor', fn ($m) => $m->where('motor_no', 'like', "%{$v}%"))
                    ->orWhereHas('replacementMotor', fn ($m) => $m->where('motor_no', 'like', "%{$v}%"));
            }))
            ->when($filters['machine_no'], fn ($q, $v) => $q->where(fn ($w) => $w->where('origin_machine_no', 'like', "%{$v}%")->orWhere('reinstall_machine_no', 'like', "%{$v}%")))
            ->when($filters['order_number'], fn ($q, $v) => $q->where('order_number', 'like', "%{$v}%"))
            ->when($filters['pm_result_status'], fn ($q, $v) => $q->where('pm_result_status', $v))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $installations = VacuumMotorInstallation::query()
            ->with(['motor', 'replacedByMotor', 'performer'])
            ->when($filters['motor_no'], fn ($q, $v) => $q->whereHas('motor', fn ($m) => $m->where('motor_no', 'like', "%{$v}%")))
            ->when($filters['machine_no'], fn ($q, $v) => $q->where('machine_no', 'like', "%{$v}%"))
            ->when($filters['order_number'], fn ($q, $v) => $q->where('order_number', 'like', "%{$v}%"))
            ->orderByDesc('installed_at')
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        return view('reliability.pm-motor-vacuum.history', [
            'pms' => $pms,
            'installations' => $installations,
            'filters' => $filters,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $this->authorize('export', VacuumMotor::class);

        $today = now()->startOfDay();
        $motors = VacuumMotor::query()->with('latestPm')->orderBy('next_pm_date')->orderBy('motor_no')->get();

        $headers = [
            'No. Motor Vacuum',
            'Lokasi Pemasangan (No. Mesin)',
            'Status Motor',
            'Last PM Date',
            'Next PM Date',
            'PM Status',
            'Remaining Time',
        ];

        $rows = $motors->map(fn (VacuumMotor $m) => [
            $m->motor_no,
            $m->machine_no ?? '-',
            $m->status,
            $m->last_pm_date?->format('Y-m-d') ?? '-',
            $m->status === VacuumMotor::STATUS_OFF ? '-' : ($m->next_pm_date?->format('Y-m-d') ?? '-'),
            $m->pmStatus($today) ?? '-',
            $m->remainingTimeLabel($today),
        ]);

        return $this->streamXlsx('pm-motor-vacuum-' . now()->format('Y-m-d') . '.xlsx', $headers, $rows);
    }

    public function import(Request $request): RedirectResponse
    {
        $this->authorize('import', VacuumMotor::class);

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv,txt'],
        ]);

        $ext = strtolower($request->file('file')->getClientOriginalExtension());
        if (in_array($ext, ['csv', 'txt'], true)) {
            $rows = [];
            if (($handle = fopen($request->file('file')->getRealPath(), 'r')) !== false) {
                while (($row = fgetcsv($handle)) !== false) {
                    $rows[] = $row;
                }
                fclose($handle);
            }
        } else {
            $rows = (new XlsxReader)->load($request->file('file')->getRealPath())->getActiveSheet()->toArray(null, true, true, false);
        }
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

        $colMotor = $findCol(['no. motor vacuum', 'no motor vacuum', 'motor_no', 'no. motor', 'no motor']);
        $colMachine = $findCol(['no. mesin', 'no mesin', 'machine_no', 'lokasi', 'lokasi pemasangan']);
        $colLastPm = $findCol(['last pm date', 'last_pm_date', 'last pm']);
        $colStatus = $findCol(['status motor', 'status']);

        if ($colMotor === null || $colStatus === null) {
            return redirect()->route('reliability.pm-motor-vacuum.index')
                ->withErrors(['file' => 'Format kolom Excel tidak sesuai. Kolom wajib: No. Motor Vacuum, Status Motor.']);
        }

        $seenMotorNumbers = [];
        $preparedRows = [];

        foreach (array_slice($rows, 0) as $rowIndex => $row) {
            $motorNo = trim((string) ($row[$colMotor] ?? ''));
            $statusRaw = strtoupper(trim((string) ($row[$colStatus] ?? '')));

            if ($motorNo === '' && $statusRaw === '') {
                continue;
            }

            if ($motorNo === '') {
                throw ValidationException::withMessages([
                    'file' => 'Baris '.($rowIndex + 2).' memiliki No. Motor Vacuum kosong.',
                ]);
            }

            if (isset($seenMotorNumbers[$motorNo])) {
                throw ValidationException::withMessages([
                    'file' => "No. Motor Vacuum duplikat dalam file: {$motorNo}.",
                ]);
            }
            $seenMotorNumbers[$motorNo] = true;

            if (! in_array($statusRaw, VacuumMotor::STATUSES, true)) {
                throw ValidationException::withMessages([
                    'file' => "Status Motor pada baris ".($rowIndex + 2)." tidak valid: {$statusRaw}. Gunakan RUNNING, OFF, atau SPARE.",
                ]);
            }

            $preparedRows[] = [$row, $motorNo, $statusRaw];
        }

        if (empty($preparedRows)) {
            return redirect()->route('reliability.pm-motor-vacuum.index')
                ->withErrors(['file' => 'File tidak memiliki data motor yang dapat diproses.']);
        }

        $imported = 0;
        DB::transaction(function () use ($preparedRows, $colMotor, $colMachine, $colLastPm, $colStatus, $request, &$imported) {
            foreach ($preparedRows as [$row, $motorNo, $statusRaw]) {
                if ($motorNo === '') {
                    continue;
                }

                $statusRaw = strtoupper(trim((string) ($row[$colStatus] ?? 'RUNNING')));
                $status = in_array($statusRaw, VacuumMotor::STATUSES, true) ? $statusRaw : VacuumMotor::STATUS_RUNNING;

                $machineNo = $colMachine !== null ? trim((string) ($row[$colMachine] ?? '')) : null;
                $machineNo = $machineNo === '' || $machineNo === '-' ? null : $machineNo;

                $lastPmDate = null;
                if ($colLastPm !== null && ! empty($row[$colLastPm])) {
                    $rawDate = $row[$colLastPm];
                    if (is_numeric($rawDate)) {
                        $lastPmDate = Carbon::instance(ExcelDate::excelToDateTimeObject((float) $rawDate));
                    } else {
                        $lastPmDate = Carbon::parse((string) $rawDate);
                    }
                }

                $nextPmDate = ($status !== VacuumMotor::STATUS_OFF && $lastPmDate)
                    ? VacuumMotor::calculateNextPmDate($lastPmDate)
                    : null;

                $existingMotor = VacuumMotor::query()->where('motor_no', $motorNo)->first();
                $fixedMachineNo = $existingMotor?->machine_no ?: $machineNo;

                $motor = VacuumMotor::updateOrCreate(
                    ['motor_no' => $motorNo],
                    [
                        'machine_no' => $fixedMachineNo,
                        'status' => $status,
                        'last_pm_date' => $lastPmDate?->toDateString(),
                        'next_pm_date' => $nextPmDate?->toDateString(),
                    ]
                );

                if ($fixedMachineNo && ! $motor->installations()->exists()) {
                    VacuumMotorInstallation::create([
                        'motor_id' => $motor->id,
                        'machine_no' => $fixedMachineNo,
                        'installed_at' => ($lastPmDate ?? now())->toDateString(),
                        'action_type' => VacuumMotorInstallation::ACTION_INITIAL,
                        'performed_by' => $request->user()?->id,
                        'notes' => 'Initial import database motor',
                    ]);
                }

                $imported++;
            }
        });

        return redirect()
            ->route('reliability.pm-motor-vacuum.index')
            ->with('status', "Berhasil mengimpor {$imported} data motor vacuum.");
    }
}
