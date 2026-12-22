<x-app-layout>
    <x-slot name="header">Reliability — Histori &amp; Reporting PM Motor Vacuum</x-slot>

    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('reliability.pm-motor-vacuum.index') }}" class="text-sm text-neutral-600 hover:underline">&larr; Kembali ke Dashboard PM Motor Vacuum</a>
            @can('export', \App\Models\VacuumMotor::class)
                <x-button variant="secondary" href="{{ route('reliability.pm-motor-vacuum.export') }}">Export XLSX</x-button>
            @endcan
        </div>

        <form method="GET" action="{{ route('reliability.pm-motor-vacuum.history') }}" class="flex flex-wrap items-end gap-2 rounded-lg border border-neutral-200 bg-white p-4 shadow-xs">
            <div>
                <label class="block text-[11px] font-medium text-neutral-600">No. Motor</label>
                <x-text-input type="text" name="motor_no" value="{{ $filters['motor_no'] }}" placeholder="Nomor motor" class="w-36 text-sm" />
            </div>
            <div>
                <label class="block text-[11px] font-medium text-neutral-600">No. Mesin</label>
                <x-text-input type="text" name="machine_no" value="{{ $filters['machine_no'] }}" placeholder="No. Mesin" class="w-36 text-sm" />
            </div>
            <div>
                <label class="block text-[11px] font-medium text-neutral-600">Order Number</label>
                <x-text-input type="text" name="order_number" value="{{ $filters['order_number'] }}" placeholder="WO-..." class="w-36 text-sm" />
            </div>
            <div>
                <label class="block text-[11px] font-medium text-neutral-600">Hasil PM</label>
                <select name="pm_result_status" class="rounded-md border-neutral-300 text-sm shadow-xs">
                    <option value="">Semua</option>
                    <option value="HOLD" @selected($filters['pm_result_status'] === 'HOLD')>HOLD</option>
                    <option value="OPEN" @selected($filters['pm_result_status'] === 'OPEN')>OPEN</option>
                    <option value="MISS" @selected($filters['pm_result_status'] === 'MISS')>MISS</option>
                </select>
            </div>
            <x-button type="submit" variant="secondary">Filter</x-button>
            @if (collect($filters)->filter()->isNotEmpty())
                <a href="{{ route('reliability.pm-motor-vacuum.history') }}" class="text-xs text-neutral-500 hover:underline">Reset</a>
            @endif
        </form>

        {{-- PM History Table --}}
        <div class="rounded-lg border border-neutral-200 bg-white p-6 shadow-md">
            <h2 class="mb-3 text-base font-semibold text-neutral-900">Riwayat Pengerjaan PM</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-neutral-200 text-sm">
                    <thead class="bg-neutral-50 text-left text-xs font-semibold uppercase text-neutral-500">
                        <tr>
                            <th class="px-3 py-2">Tipe Transaksi</th>
                            <th class="px-3 py-2">Motor Lama Dilepas</th>
                            <th class="px-3 py-2">Motor SPARE/PM Dipasang</th>
                            <th class="px-3 py-2">Order Number</th>
                            <th class="px-3 py-2">Mesin Asal</th>
                            <th class="px-3 py-2">Motor Pengganti</th>
                            <th class="px-3 py-2">Tgl Lepas</th>
                            <th class="px-3 py-2">Tgl Selesai PM</th>
                            <th class="px-3 py-2">Tgl Instalasi</th>
                            <th class="px-3 py-2">Status Hasil</th>
                            <th class="px-3 py-2">PIC Teknisi</th>
                            <th class="px-3 py-2 text-right">Total Biaya PM</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        @forelse ($pms as $pm)
                            <tr class="hover:bg-neutral-50">
                                <td class="px-3 py-2">
                                    <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $pm->transaction_type === \App\Models\VacuumMotorPm::TRANSACTION_EMERGENCY ? 'bg-red-100 text-red-700' : 'bg-brand-50 text-brand-700' }}">
                                        {{ $pm->transaction_type === \App\Models\VacuumMotorPm::TRANSACTION_EMERGENCY ? 'Emergency' : 'PM Reguler' }}
                                    </span>
                                </td>
                                <td class="px-3 py-2 font-semibold">{{ $pm->removedMotor?->motor_no ?: '-' }}</td>
                                <td class="px-3 py-2 font-semibold">
                                    @if ($pm->motor)
                                        <a href="{{ route('reliability.pm-motor-vacuum.show', $pm->motor) }}" class="text-brand-700 hover:underline">{{ $pm->motor->motor_no }}</a>
                                    @else
                                        {{ $pm->replacementMotor?->motor_no ?: '-' }}
                                    @endif
                                </td>
                                <td class="px-3 py-2">{{ $pm->order_number }}</td>
                                <td class="px-3 py-2">{{ $pm->origin_machine_no ?: '-' }}</td>
                                <td class="px-3 py-2">{{ $pm->replacementMotor?->motor_no ?? '-' }}</td>
                                <td class="px-3 py-2">{{ $pm->removal_date?->format('d M Y') ?? '-' }}</td>
                                <td class="px-3 py-2">{{ $pm->pm_completed_date?->format('d M Y') ?? '-' }}</td>
                                <td class="px-3 py-2">{{ $pm->reinstall_date?->format('d M Y') ?? '-' }}</td>
                                <td class="px-3 py-2 font-semibold">{{ $pm->pm_result_status ?? $pm->status }}</td>
                                <td class="px-3 py-2">{{ $pm->technician_name ?? '-' }}</td>
                                <td class="px-3 py-2 text-right font-semibold">{{ number_format($pm->totalCost(), 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="12" class="px-3 py-8 text-center text-neutral-500">Belum ada riwayat PM.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $pms->links() }}</div>
        </div>

        {{-- Installation / Swap Movement History --}}
        <div class="rounded-lg border border-neutral-200 bg-white p-6 shadow-md">
            <h2 class="mb-3 text-base font-semibold text-neutral-900">Riwayat Perpindahan Motor Antar Mesin</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-neutral-200 text-sm">
                    <thead class="bg-neutral-50 text-left text-xs font-semibold uppercase text-neutral-500">
                        <tr>
                            <th class="px-3 py-2">No. Motor</th>
                            <th class="px-3 py-2">No. Mesin</th>
                            <th class="px-3 py-2">Aksi</th>
                            <th class="px-3 py-2">Tgl Pasang</th>
                            <th class="px-3 py-2">Tgl Lepas</th>
                            <th class="px-3 py-2">Order Number</th>
                            <th class="px-3 py-2">Digantikan Oleh</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        @forelse ($installations as $inst)
                            <tr>
                                <td class="px-3 py-2 font-semibold">{{ $inst->motor->motor_no }}</td>
                                <td class="px-3 py-2">{{ $inst->machine_no }}</td>
                                <td class="px-3 py-2 text-xs">{{ $inst->action_type }}</td>
                                <td class="px-3 py-2">{{ $inst->installed_at?->format('d M Y') ?? '-' }}</td>
                                <td class="px-3 py-2">{{ $inst->removed_at?->format('d M Y') ?? 'Aktif' }}</td>
                                <td class="px-3 py-2">{{ $inst->order_number ?: '-' }}</td>
                                <td class="px-3 py-2">{{ $inst->replacedByMotor?->motor_no ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-3 py-8 text-center text-neutral-500">Belum ada riwayat perpindahan motor.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
