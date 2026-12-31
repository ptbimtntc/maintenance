<?php

namespace App\Http\Controllers;

use App\Concerns\ExportsSpreadsheet;
use App\Enums\RoleName;
use App\Models\BeltLlBfoldCycle;
use App\Models\BeltLlBfoldCycleMachine;
use App\Services\BeltLlBfoldCycleService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BeltLlBfoldController extends Controller
{
    use ExportsSpreadsheet;

    public function index(Request $request, BeltLlBfoldCycleService $cycleService): View
    {
        $this->denyGuest($request);

        $today = now()->toDateString();
        $currentCycle = $cycleService->currentCycle();
        $viewMode = $request->string('view')->toString() === 'history' ? 'history' : 'current';
        $previousCycles = BeltLlBfoldCycle::query()
            ->whereDate('end_date', '<', $today)
            ->withCount('machines')
            ->orderByDesc('cycle_number')
            ->get();

        $selectedCycle = $viewMode === 'history'
            ? $previousCycles->firstWhere('id', $request->integer('cycle')) ?? $previousCycles->first()
            : $currentCycle;

        $filters = [
            'machine_no' => trim($request->string('machine_no')->toString()),
            'status' => $request->string('status')->toString(),
            'sort' => $request->string('sort')->toString(),
        ];
        $machines = $selectedCycle
            ? $this->filteredMachines($selectedCycle, $filters)->get()
            : collect();

        $currentMachines = $currentCycle?->machines()->get() ?? collect();
        $summary = [
            'total' => $currentMachines->count(),
            'open' => $currentMachines->where('status', BeltLlBfoldCycleMachine::STATUS_OPEN)->count(),
            'finished' => $currentMachines->where('status', BeltLlBfoldCycleMachine::STATUS_FINISHED)->count(),
        ];

        return view('reliability.belt-ll-bfold.index', [
            'viewMode' => $viewMode,
            'currentCycle' => $currentCycle,
            'selectedCycle' => $selectedCycle,
            'previousCycles' => $previousCycles,
            'machines' => $machines,
            'filters' => $filters,
            'summary' => $summary,
            'lastCycle' => $previousCycles->first(),
            'nextStartDate' => $cycleService->nextStartDate(),
        ]);
    }

    public function action(
        Request $request,
        BeltLlBfoldCycleMachine $cycleMachine,
        BeltLlBfoldCycleService $cycleService
    ): View {
        $this->denyGuest($request);
        $cycleMachine->load('cycle');
        $currentCycle = $cycleService->currentCycle();
        $currentItems = $cycleMachine->cycle->inspection_items_snapshot ?? [];
        $isCurrentCycle = $currentCycle?->is($cycleMachine->cycle) ?? false;

        return view('reliability.belt-ll-bfold.action', [
            'cycleMachine' => $cycleMachine,
            'items' => $currentItems,
            'standards' => $this->machineStandards($cycleMachine),
            'readOnly' => $cycleMachine->status !== BeltLlBfoldCycleMachine::STATUS_OPEN
                || ! $isCurrentCycle,
            'backView' => $isCurrentCycle ? 'current' : 'history',
        ]);
    }

    public function storeAction(
        Request $request,
        BeltLlBfoldCycleMachine $cycleMachine,
        BeltLlBfoldCycleService $cycleService
    ): RedirectResponse {
        $this->denyGuest($request);

        $currentCycle = $cycleService->currentCycle();
        abort_unless(
            $currentCycle && $currentCycle->is($cycleMachine->cycle) && $cycleMachine->status === BeltLlBfoldCycleMachine::STATUS_OPEN,
            403
        );

        $items = $cycleMachine->cycle->inspection_items_snapshot ?? [];
        $rules = [
            'order_number' => ['nullable', 'string', 'max:100'],
            'action_note' => ['nullable', 'string', 'max:10000'],
            'inspection' => ['required', 'array'],
        ];

        foreach ($items as $item) {
            $code = $item['code'];
            foreach (['before', 'after'] as $side) {
                $field = "inspection.{$code}.{$side}";
                $rules[$field] = $item['input_type'] === 'select'
                    ? ['required', 'string', Rule::in($item['options'] ?? [])]
                    : ['required', 'numeric', 'min:0', 'regex:/^\\d+(\\.\\d+)?$/'];
            }
        }

        $data = $request->validate($rules);
        $inspectionData = collect($items)->mapWithKeys(fn (array $item) => [
            $item['code'] => [
                'before' => $data['inspection'][$item['code']]['before'],
                'after' => $data['inspection'][$item['code']]['after'],
            ],
        ])->all();

        DB::transaction(function () use ($request, $cycleMachine, $data, $inspectionData) {
            $locked = BeltLlBfoldCycleMachine::query()->lockForUpdate()->findOrFail($cycleMachine->id);
            abort_unless($locked->status === BeltLlBfoldCycleMachine::STATUS_OPEN, 403);

            $locked->update([
                'status' => BeltLlBfoldCycleMachine::STATUS_FINISHED,
                'inspected_by' => $request->user()->id,
                'pic_name' => $request->user()->name,
                'inspected_at' => today(),
                'order_number' => $data['order_number'] ?? null,
                'action_note' => $data['action_note'] ?? null,
                'inspection_data' => $inspectionData,
            ]);
        });

        return redirect()
            ->route('reliability.belt-ll-bfold.action', $cycleMachine)
            ->with('status', 'Inspeksi berhasil disimpan dan status mesin menjadi FINISHED.');
    }

    public function export(Request $request, BeltLlBfoldCycleService $cycleService): StreamedResponse
    {
        $this->denyGuest($request);

        $currentCycle = $cycleService->currentCycle();
        $viewMode = $request->string('view')->toString() === 'history' ? 'history' : 'current';
        $cycles = BeltLlBfoldCycle::query()
            ->whereDate('end_date', '<', today())
            ->orderByDesc('cycle_number')
            ->get();
        $cycle = $viewMode === 'history'
            ? $cycles->firstWhere('id', $request->integer('cycle')) ?? $cycles->first()
            : $currentCycle;

        $rows = $cycle
            ? $this->filteredMachines($cycle, [
                'machine_no' => trim($request->string('machine_no')->toString()),
                'status' => $request->string('status')->toString(),
                'sort' => $request->string('sort')->toString(),
            ])->get()
            : collect();

        $headers = ['No. Siklus', 'Mulai Siklus', 'No. Mesin', 'Tipe Mesin', 'Belt', 'Status', 'PIC Action', 'Tanggal Inspeksi', 'Order Number', 'Action Note'];
        foreach ($cycle?->inspection_items_snapshot ?? [] as $item) {
            $headers[] = $item['label'].' Before';
            $headers[] = $item['label'].' After';
        }

        $exportRows = $rows->map(function (BeltLlBfoldCycleMachine $machine) use ($cycle) {
            $row = [
                $cycle->cycle_number,
                $cycle->start_date->toDateString(),
                $machine->machine_no,
                $machine->machine_type,
                $machine->belt_used,
                $machine->status,
                $machine->pic_name,
                $machine->inspected_at?->toDateString(),
                $machine->order_number,
                $machine->action_note,
            ];
            foreach ($cycle->inspection_items_snapshot ?? [] as $item) {
                $row[] = $machine->inspection_data[$item['code']]['before'] ?? null;
                $row[] = $machine->inspection_data[$item['code']]['after'] ?? null;
            }

            return $row;
        });

        return $this->streamXlsx(
            'pm-cb-bfold-cycle-'.($cycle?->cycle_number ?? 'belum-berjalan').'-'.now()->format('Y-m-d').'.xlsx',
            $headers,
            $exportRows
        );
    }

    private function filteredMachines(BeltLlBfoldCycle $cycle, array $filters): HasMany
    {
        $sorts = [
            'machine_no' => ['machine_no', 'asc'],
            'machine_no_desc' => ['machine_no', 'desc'],
            'inspected_at' => ['inspected_at', 'asc'],
            'inspected_at_desc' => ['inspected_at', 'desc'],
        ];
        $sort = $sorts[$filters['sort']] ?? $sorts['machine_no'];

        return $cycle->machines()
            ->when($filters['machine_no'] !== '', fn (Builder $query) => $query->where('machine_no', 'like', '%'.$filters['machine_no'].'%'))
            ->when(
                in_array($filters['status'], [BeltLlBfoldCycleMachine::STATUS_OPEN, BeltLlBfoldCycleMachine::STATUS_FINISHED], true),
                fn (Builder $query) => $query->where('status', $filters['status'])
            )
            ->orderByRaw("CASE WHEN status = 'OPEN' THEN 0 ELSE 1 END")
            ->orderBy($sort[0], $sort[1])
            ->orderBy('machine_no');
    }

    private function machineStandards(BeltLlBfoldCycleMachine $machine): array
    {
        $standards = [];
        foreach (['tension_390h', 'tension_1400xpz', 'tension_480h_gb', 'tension_480h_ll'] as $code) {
            $value = $machine->{$code};
            $standards[$code] = $value === null
                ? 'Belum tersedia'
                : rtrim(rtrim(number_format((float) $value, 3, '.', ''), '0'), '.')
                    .($machine->tension_unit ? ' '.$machine->tension_unit : '');
        }

        return $standards;
    }

    private function denyGuest(Request $request): void
    {
        abort_if($request->user()->hasRole(RoleName::Guest->value), 403);
    }
}
