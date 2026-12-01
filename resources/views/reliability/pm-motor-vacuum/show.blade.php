@php
$pmStatus = $motor->pmStatus($today);
$activePm = $motor->activePm;
$awaitingReinstallPm = $motor->latestPm && $motor->latestPm->status === \App\Models\VacuumMotorPm::STATUS_COMPLETED && $motor->latestPm->reinstall_date === null
    ? $motor->latestPm
    : null;
@endphp

<x-app-layout>
    <x-slot name="header">Detail Motor Vacuum — {{ $motor->motor_no }}</x-slot>

    <div class="max-w-5xl space-y-6">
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

        {{-- Form A & C: Pertukaran Motor untuk PM (only when OPEN/MISS and no active PM in workshop) --}}
        @can('performPm', $motor)
            @if ($motor->isPmActionable($today) && ! $activePm && ! $awaitingReinstallPm && $motor->machine_no)
                <div class="rounded-lg border border-amber-200 bg-white p-6 shadow-md">
                    <h2 class="mb-1 text-base font-semibold text-neutral-900">Form Proses PM &amp; Pertukaran Motor</h2>
                    <p class="mb-4 text-xs text-neutral-500">
                        Motor <strong>{{ $motor->motor_no }}</strong> akan dilepas dari mesin <strong>{{ $motor->machine_no }}</strong> menjadi SPARE (menjalani PM di workshop), dan motor SPARE pengganti akan dipasang menjadi RUNNING.
                    </p>

                    <form method="POST" action="{{ route('reliability.pm-motor-vacuum.swap', $motor) }}" class="space-y-4">
                        @csrf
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
                                <x-text-input id="order_number" name="order_number" type="text" class="mt-1 block w-full" value="{{ old('order_number') }}" placeholder="Contoh: WO-2026-001" required />
                                <x-input-error :messages="$errors->get('order_number')" class="mt-1" />
                            </div>
                            <div>
                                <x-input-label for="replacement_motor_id" value="No. Motor SPARE Pengganti" />
                                <select id="replacement_motor_id" name="replacement_motor_id" class="mt-1 block w-full rounded-md border-neutral-300 text-sm shadow-xs focus:border-brand-500 focus:ring-brand-500" required>
                                    <option value="">-- Pilih Motor SPARE --</option>
                                    @foreach ($spareMotors as $sp)
                                        <option value="{{ $sp->id }}" @selected(old('replacement_motor_id') == $sp->id)>
                                            {{ $sp->motor_no }} (Next PM: {{ $sp->next_pm_date?->format('d M Y') ?? '-' }})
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
            @endif

            {{-- Form Penyelesaian PM di Workshop --}}
            @if ($activePm)
                <div class="rounded-lg border border-brand-200 bg-white p-6 shadow-md">
                    <h2 class="mb-1 text-base font-semibold text-neutral-900">Penyelesaian PM di Workshop (Order: {{ $activePm->order_number }})</h2>
                    <p class="mb-4 text-xs text-neutral-500">
                        Dilepas dari mesin <strong>{{ $activePm->origin_machine_no }}</strong> pada {{ $activePm->removal_date?->format('d M Y') }}, digantikan oleh <strong>{{ $activePm->replacementMotor?->motor_no ?? '-' }}</strong>.
                    </p>

                    <form method="POST" action="{{ route('reliability.pm-motor-vacuum.pms.complete', [$motor, $activePm]) }}" class="space-y-5">
                        @csrf
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <x-input-label for="pm_completed_date" value="Tanggal Selesai PM" />
                                <x-text-input id="pm_completed_date" name="pm_completed_date" type="date" class="mt-1 block w-full" value="{{ old('pm_completed_date', now()->toDateString()) }}" required />
                            </div>
                            <div>
                                <x-input-label for="complete_notes" value="Catatan Pengerjaan PM" />
                                <x-text-input id="complete_notes" name="notes" type="text" class="mt-1 block w-full" value="{{ old('notes', $activePm->notes) }}" />
                            </div>
                        </div>

                        {{-- Checklist Digital Section --}}
                        <div class="rounded-md border border-neutral-200 p-4">
                            <h3 class="mb-2 text-sm font-semibold text-neutral-800">Checklist Digital PM</h3>
                            @if ($checklistItems->isEmpty())
                                <p class="text-xs text-neutral-500">Item checklist digital belum tersedia. Menunggu gambar checklist PM Motor Vacuum untuk dikonfigurasi.</p>
                            @else
                                <div class="space-y-2">
                                    @foreach ($checklistItems as $item)
                                        <div class="flex flex-wrap items-center gap-3 border-b border-neutral-100 pb-2 text-sm">
                                            <label class="flex items-center gap-2 font-medium text-neutral-800">
                                                <input type="checkbox" name="checklist[{{ $item->id }}][is_checked]" value="1" class="rounded border-neutral-300 text-brand-600 focus:ring-brand-500">
                                                <span>{{ $item->item_name }}</span>
                                            </label>
                                            @if ($item->requires_input)
                                                <input type="text" name="checklist[{{ $item->id }}][inspection_result]" placeholder="Hasil pemeriksaan" class="rounded-md border-neutral-300 text-xs">
                                            @endif
                                            <input type="text" name="checklist[{{ $item->id }}][notes]" placeholder="Catatan" class="flex-1 rounded-md border-neutral-300 text-xs">
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        {{-- Part Usage & Cost Monitoring Section --}}
                        <div class="rounded-md border border-neutral-200 p-4">
                            <h3 class="mb-2 text-sm font-semibold text-neutral-800">Penggunaan Part &amp; Cost Monitoring</h3>
                            @if ($parts->isEmpty())
                                <p class="text-xs text-neutral-500">Database part dan harga belum tersedia. Menunggu daftar part dan harga resmi.</p>
                            @else
                                <div class="space-y-2">
                                    @for ($i = 0; $i < 3; $i++)
                                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                                            <select name="parts[{{ $i }}][part_id]" class="rounded-md border-neutral-300 text-sm">
                                                <option value="">-- Pilih Part --</option>
                                                @foreach ($parts as $part)
                                                    <option value="{{ $part->id }}">{{ $part->part_name }} (Rp {{ number_format($part->unit_price, 0, ',', '.') }})</option>
                                                @endforeach
                                            </select>
                                            <x-text-input type="number" step="0.01" min="0.01" name="parts[{{ $i }}][quantity]" placeholder="Qty" class="text-sm" />
                                        </div>
                                    @endfor
                                </div>
                            @endif
                        </div>

                        <div class="flex justify-end">
                            <x-primary-button type="submit">Selesaikan PM</x-primary-button>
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
                            <x-input-label for="reinstall_machine_no" value="No. Mesin Tujuan" />
                            <x-text-input id="reinstall_machine_no" name="reinstall_machine_no" type="text" class="mt-1 block w-full" value="{{ old('reinstall_machine_no') }}" placeholder="Contoh: MC-01" required />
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

        {{-- PM History for this Motor --}}
        <div class="rounded-lg border border-neutral-200 bg-white p-6 shadow-md">
            <h2 class="mb-3 text-base font-semibold text-neutral-900">Histori PM Motor {{ $motor->motor_no }}</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-neutral-200 text-sm">
                    <thead class="bg-neutral-50 text-left text-xs font-semibold uppercase text-neutral-500">
                        <tr>
                            <th class="px-3 py-2">Order No.</th>
                            <th class="px-3 py-2">Mesin Asal</th>
                            <th class="px-3 py-2">Motor Pengganti</th>
                            <th class="px-3 py-2">Tgl Lepas</th>
                            <th class="px-3 py-2">Tgl Selesai PM</th>
                            <th class="px-3 py-2">Tgl Re-Instal</th>
                            <th class="px-3 py-2">Status Hasil</th>
                            <th class="px-3 py-2">Teknisi</th>
                            <th class="px-3 py-2 text-right">Total Cost</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        @forelse ($motor->pms as $pm)
                            <tr>
                                <td class="px-3 py-2 font-medium">{{ $pm->order_number }}</td>
                                <td class="px-3 py-2">{{ $pm->origin_machine_no ?: '-' }}</td>
                                <td class="px-3 py-2">{{ $pm->replacementMotor?->motor_no ?? '-' }}</td>
                                <td class="px-3 py-2">{{ $pm->removal_date?->format('d M Y') ?? '-' }}</td>
                                <td class="px-3 py-2">{{ $pm->pm_completed_date?->format('d M Y') ?? '-' }}</td>
                                <td class="px-3 py-2">{{ $pm->reinstall_date?->format('d M Y') ?? '-' }} {{ $pm->reinstall_machine_no ? "({$pm->reinstall_machine_no})" : '' }}</td>
                                <td class="px-3 py-2 font-semibold">{{ $pm->pm_result_status ?? $pm->status }}</td>
                                <td class="px-3 py-2">{{ $pm->technician_name ?? '-' }}</td>
                                <td class="px-3 py-2 text-right">Rp {{ number_format($pm->totalCost(), 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-3 py-6 text-center text-neutral-500">Belum ada histori PM untuk motor ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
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
