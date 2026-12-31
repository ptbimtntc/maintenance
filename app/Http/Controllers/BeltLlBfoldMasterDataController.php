<?php

namespace App\Http\Controllers;

use App\Models\BeltLlBfoldInspectionItem;
use App\Models\BeltLlBfoldMachine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BeltLlBfoldMasterDataController extends Controller
{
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
}
