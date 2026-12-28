@php
$pmStatus = $motor->pmStatus($today);
$partsPayload = $parts->map(fn ($p) => [
    'id' => $p->id,
    'code' => $p->part_code ?? '',
    'name' => $p->part_name,
    'price' => (float) $p->unit_price,
])->values();
@endphp

<x-app-layout>
    <x-slot name="header">Detail Motor Vacuum — {{ $motor->motor_no }}</x-slot>

    <div class="max-w-6xl space-y-6">
        <div class="flex items-center justify-between gap-3">
            <a href="{{ route('reliability.pm-motor-vacuum.index') }}" class="text-sm text-neutral-600 hover:underline">&larr; Kembali ke Dashboard PM Motor Vacuum</a>
            <a href="{{ route('reliability.pm-motor-vacuum.history', ['motor_no' => $motor->motor_no]) }}" class="text-sm font-medium text-brand-700 hover:underline">Lihat di Laporan Histori &rarr;</a>
        </div>

        @if (session('status'))
            <div class="rounded-md bg-success-50 px-4 py-3 text-sm text-success-800">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="rounded-md bg-danger-50 px-4 py-3 text-sm text-danger-800">
                <ul class="list-disc pl-4 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Motor Information Card --}}
        <div class="rounded-lg border border-neutral-200 bg-white p-6 shadow-md">
            <h2 class="mb-4 text-base font-semibold text-neutral-900">Informasi Motor Vacuum</h2>
            <dl class="grid grid-cols-2 gap-4 text-sm sm:grid-cols-3 lg:grid-cols-6">
                <div>
                    <dt class="text-[11px] font-medium uppercase text-neutral-500">No. Motor</dt>
                    <dd class="mt-0.5 font-semibold text-neutral-900">{{ $motor->motor_no }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] font-medium uppercase text-neutral-500">Lokasi (No. Mesin)</dt>
                    <dd class="mt-0.5 font-medium text-neutral-800">{{ $motor->machine_no ?: ($motor->status === 'SPARE' ? 'Workshop / Spare' : '-') }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] font-medium uppercase text-neutral-500">Status Motor</dt>
                    <dd class="mt-0.5 font-semibold">{{ $motor->status }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] font-medium uppercase text-neutral-500">Last PM Date</dt>
                    <dd class="mt-0.5">{{ $motor->last_pm_date?->format('d M Y') ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] font-medium uppercase text-neutral-500">Next PM Date</dt>
                    <dd class="mt-0.5 font-medium">{{ $motor->status === 'OFF' ? '-' : ($motor->next_pm_date?->format('d M Y') ?? '-') }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] font-medium uppercase text-neutral-500">PM Status</dt>
                    <dd class="mt-0.5 font-semibold">{{ $pmStatus ?? '-' }} ({{ $motor->remainingTimeLabel($today) }})</dd>
                </div>
            </dl>
        </div>

        {{-- Pertukaran Motor untuk PM (OPEN/MISS) atau emergency replacement (HOLD) --}}
        @can('performPm', $motor)
            @if ($motor->isPmActionable($today) && ! $activePm && ! $awaitingReinstallPm && $motor->machine_no)
                <div class="rounded-lg border border-amber-200 bg-white p-6 shadow-md">
                    <h2 class="mb-1 text-base font-semibold text-neutral-900">Form Proses PM &amp; Pertukaran Motor</h2>
                    <p class="mb-4 text-xs text-neutral-500">
                        Motor <strong>{{ $motor->motor_no }}</strong> akan dilepas dari mesin <strong>{{ $motor->machine_no }}</strong> menjadi SPARE (menjalani PM di workshop), dan motor SPARE pengganti akan dipasang menjadi RUNNING.
                    </p>

                    <form method="POST" action="{{ route('reliability.pm-motor-vacuum.swap', $motor) }}" class="space-y-4">
                        @csrf
                        <input type="hidden" name="transaction_type" value="PM">
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <x-input-label value="No. Motor Diturunkan untuk PM" />
                                <x-text-input type="text" class="mt-1 block w-full bg-neutral-100" value="{{ $motor->motor_no }}" readonly />
                            </div>
                            <div>
                                <x-input-label value="No. Mesin Asal" />
                                <x-text-input type="text" class="mt-1 block w-full bg-neutral-100" value="{{ $motor->machine_no }}" readonly />
                            </div>
                            <div>
                                <x-input-label for="removal_date" value="Tanggal Pelepasan" />
                                <x-text-input id="removal_date" name="removal_date" type="date" class="mt-1 block w-full" value="{{ old('removal_date', now()->toDateString()) }}" required />
                                <x-input-error :messages="$errors->get('removal_date')" class="mt-1" />
                            </div>
                            <div>
                                <x-input-label for="order_number" value="Order Number (Wajib)" />
                                <x-text-input id="order_number" name="order_number" type="text" inputmode="numeric" pattern="[0-9]{8}" maxlength="8" class="mt-1 block w-full" value="{{ old('order_number') }}" placeholder="Contoh: 12345678" required />
                                <x-input-error :messages="$errors->get('order_number')" class="mt-1" />
                            </div>
                            <div>
                                <x-input-label for="replacement_motor_id" value="No. Motor SPARE Pengganti" />
                                <select id="replacement_motor_id" name="replacement_motor_id" class="mt-1 block w-full rounded-md border-neutral-300 text-sm shadow-xs focus:border-brand-500 focus:ring-brand-500" required>
                                    <option value="">-- Pilih Motor SPARE --</option>
                                    @foreach ($spareMotors as $sp)
                                        <option value="{{ $sp->id }}" @selected(old('replacement_motor_id') == $sp->id)>
                                            {{ $sp->motor_no }} {{ $sp->machine_no ? "({$sp->machine_no})" : '' }} (Next PM: {{ $sp->next_pm_date?->format('d M Y') ?? '-' }})
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('replacement_motor_id')" class="mt-1" />
                            </div>
                            <div>
                                <x-input-label for="replacement_install_date" value="Tanggal Instalasi Motor SPARE" />
                                <x-text-input id="replacement_install_date" name="replacement_install_date" type="date" class="mt-1 block w-full" value="{{ old('replacement_install_date', now()->toDateString()) }}" required />
                                <x-input-error :messages="$errors->get('replacement_install_date')" class="mt-1" />
                            </div>
                        </div>

                        <div>
                            <x-input-label for="notes" value="Catatan" />
                            <textarea id="notes" name="notes" rows="2" class="mt-1 block w-full rounded-md border-neutral-300 text-sm shadow-xs focus:border-brand-500 focus:ring-brand-500">{{ old('notes') }}</textarea>
                        </div>

                        <div class="flex justify-end">
                            <x-primary-button type="submit">Simpan Pertukaran &amp; Mulai PM</x-primary-button>
                        </div>
                    </form>
                </div>
            @elseif ($pmStatus === \App\Models\VacuumMotor::PM_HOLD && ! $activePm && ! $awaitingReinstallPm && $motor->machine_no)
                <div x-data="{ emergencyOpen: false }" class="rounded-lg border border-red-200 bg-white p-6 shadow-md">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="text-base font-semibold text-neutral-900">Emergency Motor Replacement</h2>
                            <p class="mt-1 text-xs text-neutral-500">Tersedia untuk motor HOLD yang mengalami kerusakan sebelum jadwal PM H-14.</p>
                        </div>
                        <button type="button" @click="emergencyOpen = !emergencyOpen" class="rounded-md border border-red-300 bg-red-50 px-3 py-2 text-sm font-semibold text-red-700 hover:bg-red-100">
                            <span x-text="emergencyOpen ? 'Tutup Form Emergency' : 'Emergency Motor Replacement'"></span>
                        </button>
                    </div>

                    <form x-show="emergencyOpen" x-cloak method="POST" action="{{ route('reliability.pm-motor-vacuum.swap', $motor) }}" class="mt-5 space-y-4">
                        @csrf
                        <input type="hidden" name="transaction_type" value="EMERGENCY">
                        <p class="text-xs text-red-700">Penggantian emergency tidak membuka jadwal PM reguler dan tidak mengubah status HOLD ini menjadi OPEN.</p>
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <x-input-label value="No. Motor Diturunkan" />
                                <x-text-input type="text" class="mt-1 block w-full bg-neutral-100" value="{{ $motor->motor_no }}" readonly />
                            </div>
                            <div>
                                <x-input-label value="No. Mesin Asal" />
                                <x-text-input type="text" class="mt-1 block w-full bg-neutral-100" value="{{ $motor->machine_no }}" readonly />
                            </div>
                            <div>
                                <x-input-label for="emergency_removal_date" value="Tanggal Pelepasan" />
                                <x-text-input id="emergency_removal_date" name="removal_date" type="date" class="mt-1 block w-full" value="{{ old('removal_date', now()->toDateString()) }}" required />
                                <x-input-error :messages="$errors->get('removal_date')" class="mt-1" />
                            </div>
                            <div>
                                <x-input-label for="emergency_order_number" value="Order Number Emergency (Maks. 10 Digit)" />
                                <x-text-input id="emergency_order_number" name="order_number" type="text" inputmode="numeric" pattern="[0-9]{1,10}" maxlength="10" class="mt-1 block w-full" value="{{ old('order_number') }}" placeholder="Contoh: 1234567890" required />
                                <x-input-error :messages="$errors->get('order_number')" class="mt-1" />
                            </div>
                            <div>
                                <x-input-label for="emergency_replacement_motor_id" value="No. Motor SPARE Pengganti" />
                                <select id="emergency_replacement_motor_id" name="replacement_motor_id" class="mt-1 block w-full rounded-md border-neutral-300 text-sm shadow-xs focus:border-red-500 focus:ring-red-500" required>
                                    <option value="">-- Pilih Motor SPARE --</option>
                                    @foreach ($spareMotors as $sp)
                                        <option value="{{ $sp->id }}" @selected(old('replacement_motor_id') == $sp->id)>
                                            {{ $sp->motor_no }} {{ $sp->machine_no ? "({$sp->machine_no})" : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('replacement_motor_id')" class="mt-1" />
                            </div>
                            <div>
                                <x-input-label for="emergency_replacement_install_date" value="Tanggal Instalasi Motor SPARE" />
                                <x-text-input id="emergency_replacement_install_date" name="replacement_install_date" type="date" class="mt-1 block w-full" value="{{ old('replacement_install_date', now()->toDateString()) }}" required />
                                <x-input-error :messages="$errors->get('replacement_install_date')" class="mt-1" />
                            </div>
                        </div>

                        <div>
                            <x-input-label for="emergency_notes" value="Catatan" />
                            <textarea id="emergency_notes" name="notes" rows="2" class="mt-1 block w-full rounded-md border-neutral-300 text-sm shadow-xs focus:border-red-500 focus:ring-red-500">{{ old('notes') }}</textarea>
                        </div>

                        <div class="flex justify-end">
                            <button type="submit" class="rounded-md bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">Konfirmasi Emergency Replacement</button>
                        </div>
                    </form>
                </div>
            @endif

            {{-- Form Penyelesaian PM di Workshop: Checklist Digital + Part Replacement --}}
            @if ($activePm)
                <div class="rounded-lg border border-brand-200 bg-white p-6 shadow-md">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-2 border-b border-neutral-200 pb-3">
                        <div>
                            <h2 class="text-base font-bold uppercase text-neutral-900">PREVENTIVE MAINTENANCE CHECK LIST MOTOR VACUUM</h2>
                            <p class="text-xs text-neutral-500">
                                Order Number: <strong>{{ $activePm->order_number }}</strong> |
                                Mesin Asal: <strong>{{ $activePm->origin_machine_no }}</strong> |
                                Motor Lama Dilepas: <strong>{{ $activePm->removedMotor?->motor_no ?? '-' }}</strong> |
                                Motor SPARE Dipasang: <strong>{{ $activePm->motor?->motor_no ?? $activePm->replacementMotor?->motor_no ?? '-' }}</strong>
                            </p>
                        </div>
                        <span class="rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-700">PM Periode: 30 W</span>
                        <form method="POST" action="{{ route('reliability.pm-motor-vacuum.pms.cancel', [$motor, $activePm]) }}" onsubmit="return confirm('Batalkan pertukaran PM ini? Status dan jadwal motor akan dikembalikan ke kondisi sebelum pertukaran.')">
                            @csrf
                            <button type="submit" class="rounded-md border border-red-300 bg-white px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-50">
                                Cancel PM
                            </button>
                        </form>
                    </div>

                    <form method="POST" action="{{ route('reliability.pm-motor-vacuum.pms.complete', [$motor, $activePm]) }}" class="space-y-6">
                        @csrf
                        <div class="grid grid-cols-1 gap-4 rounded-md bg-neutral-50 p-4 text-sm sm:grid-cols-4">
                            <div>
                                <span class="block text-[11px] font-medium uppercase text-neutral-500">Name (PIC)</span>
                                <span class="font-semibold text-neutral-900">{{ auth()->user()->name }}</span>
                                <p class="text-[10px] text-neutral-400">Mohon tidak menggunakan inisial</p>
                            </div>
                            <div>
                                <x-input-label for="pm_completed_date" value="Tgl PM Actual" />
                                <x-text-input id="pm_completed_date" name="pm_completed_date" type="date" class="mt-1 block w-full text-sm" value="{{ old('pm_completed_date', now()->toDateString()) }}" required />
                            </div>
                            <div>
                                <span class="block text-[11px] font-medium uppercase text-neutral-500">Machine</span>
                                <span class="font-semibold text-neutral-900">{{ $activePm->origin_machine_no }}</span>
                            </div>
                            <div>
                                <span class="block text-[11px] font-medium uppercase text-neutral-500">No. Motor Vacuum PM / SPARE</span>
                                <span class="font-semibold text-neutral-900">{{ $activePm->motor?->motor_no ?? $activePm->replacementMotor?->motor_no ?? '-' }}</span>
                            </div>
                        </div>

                        {{-- Checklist Digital Table matching Excel layout --}}
                        <div class="overflow-x-auto rounded-md border border-neutral-200">
                            <table class="min-w-full divide-y divide-neutral-200 text-sm">
                                <thead class="bg-neutral-100 text-left text-xs font-semibold uppercase text-neutral-600">
                                    <tr>
                                        <th rowspan="2" class="border-r border-neutral-200 px-3 py-2">Pos</th>
                                        <th rowspan="2" class="border-r border-neutral-200 px-3 py-2">Item</th>
                                        <th rowspan="2" class="border-r border-neutral-200 px-3 py-2">Specification</th>
                                        <th colspan="4" class="border-r border-neutral-200 px-3 py-1.5 text-center">How to Check</th>
                                        <th rowspan="2" class="px-3 py-2">Remarks</th>
                                    </tr>
                                    <tr class="bg-neutral-50 text-center text-[11px]">
                                        <th class="border-r border-neutral-200 px-2 py-1">Clean</th>
                                        <th class="border-r border-neutral-200 px-2 py-1">Check</th>
                                        <th class="border-r border-neutral-200 px-2 py-1">Lub.</th>
                                        <th class="border-r border-neutral-200 px-2 py-1">Repl</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-neutral-100">
                                    @php $lastSection = null; @endphp
                                    @foreach ($checklistItems as $item)
                                        <tr class="hover:bg-neutral-50">
                                            <td class="border-r border-neutral-100 px-3 py-2 font-semibold text-neutral-700 whitespace-nowrap">
                                                {{ $lastSection !== $item->section ? $item->section : '' }}
                                                @php $lastSection = $item->section; @endphp
                                            </td>
                                            <td class="border-r border-neutral-100 px-3 py-2 font-medium text-neutral-900 whitespace-nowrap">{{ $item->item_name }}</td>
                                            <td class="border-r border-neutral-100 px-3 py-2 text-neutral-600">{{ $item->standard ?: '-' }}</td>
                                            @foreach (['clean_checked' => $item->has_clean, 'check_checked' => $item->has_check, 'lub_checked' => $item->has_lub, 'repl_checked' => $item->has_repl] as $field => $enabled)
                                                <td class="border-r border-neutral-100 px-2 py-2 text-center">
                                                    @if ($enabled || (! $item->has_clean && ! $item->has_check && ! $item->has_lub && ! $item->has_repl && $field === 'check_checked'))
                                                        <label class="relative inline-flex h-6 w-6 cursor-pointer items-center justify-center">
                                                            <input type="checkbox"
                                                                   name="checklist[{{ $item->id }}][{{ $field }}]"
                                                                   value="1"
                                                                   @checked(old("checklist.{$item->id}.{$field}"))
                                                                   class="peer absolute inset-0 z-10 m-0 h-6 w-6 cursor-pointer opacity-0">
                                                            <span class="pointer-events-none flex h-6 w-6 items-center justify-center rounded border border-neutral-400 bg-white text-sm font-bold text-transparent transition hover:border-brand-500 peer-checked:border-success-600 peer-checked:bg-success-600 peer-checked:text-white peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-brand-600">
                                                                ✓
                                                            </span>
                                                        </label>
                                                    @else
                                                        <span class="text-neutral-300">-</span>
                                                    @endif
                                                </td>
                                            @endforeach
                                            <td class="px-3 py-2">
                                                <input type="text" name="checklist[{{ $item->id }}][notes]" value="{{ old("checklist.{$item->id}.notes") }}" placeholder="Remarks..." class="w-full rounded border-neutral-300 text-xs">
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        {{-- Footer fields matching Excel checklist --}}
                        <div class="grid grid-cols-1 gap-4 rounded-md border border-neutral-200 bg-neutral-50 p-4 sm:grid-cols-4">
                            <div class="sm:col-span-2">
                                <x-input-label for="checklist_comment" value="COMMENT" />
                                <textarea id="checklist_comment" name="checklist_comment" rows="2" class="mt-1 block w-full rounded-md border-neutral-300 text-sm">{{ old('checklist_comment') }}</textarea>
                            </div>
                            <div>
                                <x-input-label for="pressure_before_mbar" value="Pressure Vacuum Before (Mbar)" />
                                <x-text-input id="pressure_before_mbar" name="pressure_before_mbar" type="text" class="mt-1 block w-full text-sm" value="{{ old('pressure_before_mbar') }}" placeholder="... Mbar" />
                                <x-input-label for="pressure_after_mbar" value="Pressure Vacuum After (Mbar)" class="mt-2" />
                                <x-text-input id="pressure_after_mbar" name="pressure_after_mbar" type="text" class="mt-1 block w-full text-sm" value="{{ old('pressure_after_mbar') }}" placeholder="... Mbar" />
                            </div>
                            <div>
                                <x-input-label for="motor_rotation_ok" value="Putaran Motor tidak terbalik" />
                                <select id="motor_rotation_ok" name="motor_rotation_ok" class="mt-1 block w-full rounded-md border-neutral-300 text-sm">
                                    <option value="OK (Tidak Terbalik)" @selected(old('motor_rotation_ok') === 'OK (Tidak Terbalik)')>OK (Tidak Terbalik)</option>
                                    <option value="Perlu Perbaikan" @selected(old('motor_rotation_ok') === 'Perlu Perbaikan')>Perlu Perbaikan</option>
                                </select>
                            </div>
                        </div>

                        {{-- Part Replacement & Cost Monitoring (Dynamic Alpine Rows) --}}
                        <div class="rounded-md border border-neutral-200 p-4"
                             x-data="{
                                 partsList: {{ \Illuminate\Support\Js::from($partsPayload) }},
                                 rows: [{ part_id: '', part_code: '', unit_price: 0, quantity: 1 }],
                                 addRow() { this.rows.push({ part_id: '', part_code: '', unit_price: 0, quantity: 1 }); },
                                 removeRow(i) { this.rows.splice(i, 1); },
                                 onPartChange(row) {
                                     const found = this.partsList.find(p => String(p.id) === String(row.part_id));
                                     row.part_code = found ? found.code : '';
                                     row.unit_price = found ? Number(found.price) : 0;
                                 },
                                 subtotal(row) {
                                     if (!row.part_id || !row.quantity) return 0;
                                     return Number(row.quantity) * Number(row.unit_price);
                                 },
                                 totalCost() {
                                     return this.rows.reduce((sum, r) => sum + this.subtotal(r), 0);
                                 }
                             }">
                            <div class="mb-3 flex items-center justify-between">
                                <div>
                                    <h3 class="text-sm font-semibold text-neutral-900">Part Replacement &amp; Cost Monitoring</h3>
                                    <p class="text-xs text-neutral-500">Pilih part dari Master Data; kode part, harga satuan, subtotal, dan total biaya PM terhitung otomatis.</p>
                                </div>
                                <button type="button" @click="addRow()" class="rounded-md border border-brand-300 bg-brand-50 px-3 py-1.5 text-xs font-medium text-brand-700 hover:bg-brand-100">+ Tambah Part</button>
                            </div>

                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-neutral-200 text-sm">
                                    <thead class="bg-neutral-50 text-left text-xs font-semibold uppercase text-neutral-500">
                                        <tr>
                                            <th class="px-2 py-2">Nama Part</th>
                                            <th class="px-2 py-2">Kode Part</th>
                                            <th class="px-2 py-2 text-right">Unit Price</th>
                                            <th class="px-2 py-2 text-right">Quantity</th>
                                            <th class="px-2 py-2 text-right">Subtotal</th>
                                            <th class="px-2 py-2"></th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-neutral-100">
                                        <template x-for="(row, index) in rows" :key="index">
                                            <tr>
                                                <td class="px-2 py-2">
                                                    <select :name="'parts[' + index + '][part_id]'" x-model="row.part_id" @change="onPartChange(row)" class="w-full min-w-[220px] rounded-md border-neutral-300 text-xs">
                                                        <option value="">-- Pilih Part (Opsional) --</option>
                                                        <template x-for="p in partsList" :key="p.id">
                                                            <option :value="p.id" x-text="p.name"></option>
                                                        </template>
                                                    </select>
                                                </td>
                                                <td class="px-2 py-2 text-xs text-neutral-600" x-text="row.part_code || '-'"></td>
                                                <td class="px-2 py-2 text-right text-xs text-neutral-700" x-text="row.unit_price.toFixed(2)"></td>
                                                <td class="px-2 py-2 text-right">
                                                    <input type="number" step="0.01" min="0.01" :name="'parts[' + index + '][quantity]'" x-model="row.quantity" class="w-20 rounded-md border-neutral-300 text-right text-xs">
                                                </td>
                                                <td class="px-2 py-2 text-right text-xs font-semibold text-neutral-900" x-text="subtotal(row).toFixed(2)"></td>
                                                <td class="px-2 py-2 text-right">
                                                    <button type="button" @click="removeRow(index)" x-show="rows.length > 1" class="text-xs text-danger-600 hover:underline">Hapus</button>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                    <tfoot>
                                        <tr class="border-t border-neutral-300 bg-neutral-50 font-semibold">
                                            <td colspan="4" class="px-2 py-2 text-right text-xs uppercase text-neutral-600">Total PM Cost</td>
                                            <td class="px-2 py-2 text-right text-sm text-brand-700" x-text="totalCost().toFixed(2)"></td>
                                            <td></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>

                        <div class="flex justify-end">
                            <x-primary-button type="submit">Selesaikan PM &amp; Simpan Checklist</x-primary-button>
                        </div>
                    </form>
                </div>
            @endif

            {{-- Form Instalasi Kembali Setelah PM Selesai --}}
            @if ($awaitingReinstallPm)
                <div class="rounded-lg border border-success-200 bg-white p-6 shadow-md">
                    <h2 class="mb-1 text-base font-semibold text-neutral-900">Instalasi Kembali Setelah PM Selesai</h2>
                    <p class="mb-4 text-xs text-neutral-500">
                        PM selesai pada {{ $awaitingReinstallPm->pm_completed_date?->format('d M Y') }} ({{ $awaitingReinstallPm->pm_result_status }}). Tanggal instalasi ke mesin akan menjadi dasar perhitungan Next PM Date (+30 minggu).
                    </p>

                    <form method="POST" action="{{ route('reliability.pm-motor-vacuum.pms.reinstall', [$motor, $awaitingReinstallPm]) }}" class="grid grid-cols-1 gap-4 sm:grid-cols-3 sm:items-end">
                        @csrf
                        <div>
                            <x-input-label value="No. Mesin (Tetap)" />
                            <x-text-input type="text" class="mt-1 block w-full bg-neutral-100" value="{{ $motor->machine_no ?: $awaitingReinstallPm->origin_machine_no ?: '-' }}" readonly />
                        </div>
                        <div>
                            <x-input-label for="reinstall_date" value="Tanggal Instalasi" />
                            <x-text-input id="reinstall_date" name="reinstall_date" type="date" class="mt-1 block w-full" value="{{ old('reinstall_date', now()->toDateString()) }}" required />
                        </div>
                        <div>
                            <x-primary-button type="submit">Instal ke Mesin &amp; Reset Cycle 30 Minggu</x-primary-button>
                        </div>
                    </form>
                </div>
            @endif
        @endcan

        {{-- PM History for this Motor (with expandable Checklist & Part Snapshot) --}}
        <div class="rounded-lg border border-neutral-200 bg-white p-6 shadow-md">
            <h2 class="mb-3 text-base font-semibold text-neutral-900">Histori PM Motor {{ $motor->motor_no }}</h2>
            <div class="space-y-3">
                @forelse ($motorPms as $pm)
                    <div x-data="{ open: false }" class="rounded-md border border-neutral-200">
                        <div class="flex flex-wrap items-center justify-between gap-3 bg-neutral-50 px-4 py-3 text-sm">
                            <div class="flex flex-wrap items-center gap-4">
                                <span class="font-semibold text-neutral-900">Order: {{ $pm->order_number }}</span>
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $pm->transaction_type === \App\Models\VacuumMotorPm::TRANSACTION_EMERGENCY ? 'bg-red-100 text-red-700' : 'bg-brand-50 text-brand-700' }}">
                                    {{ $pm->transaction_type === \App\Models\VacuumMotorPm::TRANSACTION_EMERGENCY ? 'Emergency Replacement' : 'PM Reguler' }}
                                </span>
                                <span class="text-neutral-600">Tgl Selesai: {{ $pm->pm_completed_date?->format('d M Y') ?? '-' }}</span>
                                <span class="text-neutral-600">Mesin: {{ $pm->origin_machine_no ?: '-' }} &rarr; {{ $pm->reinstall_machine_no ?: 'Workshop' }}</span>
                                <span class="rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-semibold text-brand-700">{{ $pm->pm_result_status ?? $pm->status }}</span>
                                <span class="text-neutral-600">PIC: {{ $pm->technician_name ?? '-' }}</span>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="font-semibold text-neutral-900">Total Cost: {{ number_format($pm->totalCost(), 2) }}</span>
                                <button type="button" @click="open = !open" class="rounded border border-neutral-300 bg-white px-2.5 py-1 text-xs font-medium text-neutral-700 hover:bg-neutral-100">
                                    <span x-text="open ? 'Tutup Detail' : 'Lihat Checklist & Part'"></span>
                                </button>
                            </div>
                        </div>

                        <div x-show="open" x-cloak class="space-y-4 border-t border-neutral-200 p-4 text-xs">
                            {{-- Historical Checklist Snapshot --}}
                            <div>
                                <h4 class="mb-2 font-semibold uppercase text-neutral-700">Histori Checklist PM</h4>
                                @if ($pm->checklistResults->isEmpty())
                                    <p class="text-neutral-500">Tidak ada detail checklist tersimpan (atau telah diarsipkan/dihapus).</p>
                                @else
                                    <div class="overflow-x-auto rounded border border-neutral-200">
                                        <table class="min-w-full divide-y divide-neutral-200">
                                            <thead class="bg-neutral-50 text-left font-semibold text-neutral-600">
                                                <tr>
                                                    <th class="px-2 py-1.5">Pos</th>
                                                    <th class="px-2 py-1.5">Item</th>
                                                    <th class="px-2 py-1.5">Specification</th>
                                                    <th class="px-2 py-1.5 text-center">Clean</th>
                                                    <th class="px-2 py-1.5 text-center">Check</th>
                                                    <th class="px-2 py-1.5 text-center">Lub.</th>
                                                    <th class="px-2 py-1.5 text-center">Repl</th>
                                                    <th class="px-2 py-1.5">Remarks</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-neutral-100">
                                                @foreach ($pm->checklistResults as $res)
                                                    <tr>
                                                        <td class="px-2 py-1.5 font-medium">{{ $res->section_snapshot ?? $res->item?->section }}</td>
                                                        <td class="px-2 py-1.5">{{ $res->item_name_snapshot ?? $res->item?->item_name }}</td>
                                                        <td class="px-2 py-1.5 text-neutral-600">{{ $res->standard_snapshot ?? $res->item?->standard }}</td>
                                                        <td class="px-2 py-1.5 text-center font-bold text-success-700">{{ $res->clean_checked ? '✓' : '-' }}</td>
                                                        <td class="px-2 py-1.5 text-center font-bold text-success-700">{{ $res->check_checked ? '✓' : '-' }}</td>
                                                        <td class="px-2 py-1.5 text-center font-bold text-success-700">{{ $res->lub_checked ? '✓' : '-' }}</td>
                                                        <td class="px-2 py-1.5 text-center font-bold text-success-700">{{ $res->repl_checked ? '✓' : '-' }}</td>
                                                        <td class="px-2 py-1.5">{{ $res->notes ?: '-' }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @endif
                                <div class="mt-2 grid grid-cols-1 gap-2 text-neutral-600 sm:grid-cols-3">
                                    <div><strong>Comment:</strong> {{ $pm->checklist_comment ?: '-' }}</div>
                                    <div><strong>Pressure (Before / After):</strong> {{ $pm->pressure_before_mbar ?: '-' }} / {{ $pm->pressure_after_mbar ?: '-' }} Mbar</div>
                                    <div><strong>Putaran Motor:</strong> {{ $pm->motor_rotation_ok ?: '-' }}</div>
                                </div>
                            </div>

                            {{-- Historical Part Replacement Snapshot --}}
                            <div>
                                <h4 class="mb-2 font-semibold uppercase text-neutral-700">Part yang Diganti (Snapshot Harga Saat Transaksi)</h4>
                                @if ($pm->partUsages->isEmpty())
                                    <p class="text-neutral-500">Tidak ada penggantian part pada PM ini.</p>
                                @else
                                    <div class="overflow-x-auto rounded border border-neutral-200">
                                        <table class="min-w-full divide-y divide-neutral-200">
                                            <thead class="bg-neutral-50 text-left font-semibold text-neutral-600">
                                                <tr>
                                                    <th class="px-2 py-1.5">Kode Part</th>
                                                    <th class="px-2 py-1.5">Nama Part</th>
                                                    <th class="px-2 py-1.5 text-right">Qty</th>
                                                    <th class="px-2 py-1.5 text-right">Unit Price</th>
                                                    <th class="px-2 py-1.5 text-right">Subtotal</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-neutral-100">
                                                @foreach ($pm->partUsages as $usage)
                                                    <tr>
                                                        <td class="px-2 py-1.5">{{ $usage->part_code ?: '-' }}</td>
                                                        <td class="px-2 py-1.5 font-medium">{{ $usage->part_name }}</td>
                                                        <td class="px-2 py-1.5 text-right">{{ number_format($usage->quantity, 2) }}</td>
                                                        <td class="px-2 py-1.5 text-right">{{ number_format($usage->unit_price, 2) }}</td>
                                                        <td class="px-2 py-1.5 text-right font-semibold">{{ number_format($usage->subtotal, 2) }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <p class="py-6 text-center text-sm text-neutral-500">Belum ada histori PM untuk motor ini.</p>
                @endforelse
            </div>
        </div>

        {{-- Installation / Swap History for this Motor --}}
        <div class="rounded-lg border border-neutral-200 bg-white p-6 shadow-md">
            <h2 class="mb-3 text-base font-semibold text-neutral-900">Histori Pemasangan &amp; Perpindahan Mesin</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-neutral-200 text-sm">
                    <thead class="bg-neutral-50 text-left text-xs font-semibold uppercase text-neutral-500">
                        <tr>
                            <th class="px-3 py-2">Mesin</th>
                            <th class="px-3 py-2">Aksi</th>
                            <th class="px-3 py-2">Tgl Pasang</th>
                            <th class="px-3 py-2">Tgl Lepas</th>
                            <th class="px-3 py-2">Order No.</th>
                            <th class="px-3 py-2">Digantikan Oleh</th>
                            <th class="px-3 py-2">Catatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        @forelse ($motor->installations as $inst)
                            <tr>
                                <td class="px-3 py-2 font-medium">{{ $inst->machine_no }}</td>
                                <td class="px-3 py-2 text-xs">{{ $inst->action_type }}</td>
                                <td class="px-3 py-2">{{ $inst->installed_at?->format('d M Y') ?? '-' }}</td>
                                <td class="px-3 py-2">{{ $inst->removed_at?->format('d M Y') ?? 'Aktif' }}</td>
                                <td class="px-3 py-2">{{ $inst->order_number ?: '-' }}</td>
                                <td class="px-3 py-2">{{ $inst->replacedByMotor?->motor_no ?? '-' }}</td>
                                <td class="px-3 py-2 text-neutral-600">{{ $inst->notes ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-3 py-6 text-center text-neutral-500">Belum ada histori pemasangan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
