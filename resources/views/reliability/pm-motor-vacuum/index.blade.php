@php
$pmBadge = fn (?string $status) => match ($status) {
    'HOLD' => 'bg-neutral-100 text-neutral-700',
    'OPEN' => 'bg-amber-100 text-amber-800',
    'FINISH ON TIME' => 'bg-success-100 text-success-800',
    'FINISHED' => 'bg-brand-100 text-brand-800',
    'MISS' => 'bg-danger-100 text-danger-800',
    default => 'bg-neutral-50 text-neutral-400',
};

$motorBadge = fn (string $status) => match ($status) {
    'RUNNING' => 'bg-success-50 text-success-700 border-success-200',
    'SPARE' => 'bg-brand-50 text-brand-700 border-brand-200',
    'OFF' => 'bg-neutral-100 text-neutral-600 border-neutral-200',
    default => 'bg-neutral-50 text-neutral-600 border-neutral-200',
};
@endphp

<x-app-layout>
    <x-slot name="header">Reliability — PM Motor Vacuum</x-slot>

    <div class="space-y-4">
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

        {{-- Summary Dashboard Cards --}}
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5 xl:grid-cols-9">
            <div class="rounded-lg border border-neutral-200 bg-white p-3 shadow-xs">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-neutral-500">Total Motor</p>
                <p class="mt-1 text-2xl font-bold text-neutral-900">{{ $summary['total'] }}</p>
            </div>
            <div class="rounded-lg border border-success-200 bg-success-50/50 p-3 shadow-xs">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-success-700">Running</p>
                <p class="mt-1 text-2xl font-bold text-success-800">{{ $summary['running'] }}</p>
            </div>
            <div class="rounded-lg border border-neutral-200 bg-neutral-50 p-3 shadow-xs">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-neutral-600">OFF</p>
                <p class="mt-1 text-2xl font-bold text-neutral-700">{{ $summary['off'] }}</p>
            </div>
            <div class="rounded-lg border border-brand-200 bg-brand-50/50 p-3 shadow-xs">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-brand-700">Spare</p>
                <p class="mt-1 text-2xl font-bold text-brand-800">{{ $summary['spare'] }}</p>
            </div>
            <div class="rounded-lg border border-neutral-200 bg-white p-3 shadow-xs">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-neutral-500">PM HOLD</p>
                <p class="mt-1 text-2xl font-bold text-neutral-700">{{ $summary['pm_hold'] }}</p>
            </div>
            <div class="rounded-lg border border-amber-200 bg-amber-50/70 p-3 shadow-xs">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-amber-700">PM OPEN</p>
                <p class="mt-1 text-2xl font-bold text-amber-800">{{ $summary['pm_open'] }}</p>
            </div>
            <div class="rounded-lg border border-brand-200 bg-white p-3 shadow-xs">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-brand-700">PM FINISHED</p>
                <p class="mt-1 text-2xl font-bold text-brand-800">{{ $summary['pm_finished'] }}</p>
            </div>
            <div class="rounded-lg border border-success-200 bg-white p-3 shadow-xs">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-success-700">FINISH ON TIME</p>
                <p class="mt-1 text-2xl font-bold text-success-800">{{ $summary['pm_finish_on_time'] }}</p>
            </div>
            <div class="rounded-lg border border-danger-200 bg-danger-50/70 p-3 shadow-xs">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-danger-700">PM MISS</p>
                <p class="mt-1 text-2xl font-bold text-danger-800">{{ $summary['pm_miss'] }}</p>
            </div>
        </div>

        {{-- Action Bar & Filters --}}
        <div class="flex flex-wrap items-end justify-between gap-3 rounded-lg border border-neutral-200 bg-white p-4 shadow-xs">
            <form method="GET" action="{{ route('reliability.pm-motor-vacuum.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label class="block text-[11px] font-medium text-neutral-600">No. Motor</label>
                    <x-text-input type="text" name="motor_no" value="{{ $filters['motor_no'] }}" placeholder="Nomor motor" class="w-32 text-sm" />
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-neutral-600">No. Mesin</label>
                    <x-text-input type="text" name="machine_no" value="{{ $filters['machine_no'] }}" placeholder="No. Mesin" class="w-32 text-sm" />
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-neutral-600">Status Motor</label>
                    <select name="status" class="rounded-md border-neutral-300 text-sm shadow-xs focus:border-brand-500 focus:ring-brand-500">
                        <option value="">Semua Status</option>
                        @foreach (\App\Models\VacuumMotor::STATUSES as $st)
                            <option value="{{ $st }}" @selected($filters['status'] === $st)>{{ $st }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-neutral-600">PM Status</label>
                    <select name="pm_status" class="rounded-md border-neutral-300 text-sm shadow-xs focus:border-brand-500 focus:ring-brand-500">
                        <option value="">Semua PM Status</option>
                        @foreach (\App\Models\VacuumMotor::PM_STATUSES as $pst)
                            <option value="{{ $pst }}" @selected($filters['pm_status'] === $pst)>{{ $pst }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-neutral-600">Periode Next PM (Dari)</label>
                    <x-text-input type="date" name="period_from" value="{{ $filters['period_from'] }}" class="text-sm" />
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-neutral-600">Periode Next PM (Sampai)</label>
                    <x-text-input type="date" name="period_to" value="{{ $filters['period_to'] }}" class="text-sm" />
                </div>
                <div class="flex items-center gap-2">
                    <x-button type="submit" variant="secondary">Filter</x-button>
                    @if (collect($filters)->filter()->isNotEmpty())
                        <a href="{{ route('reliability.pm-motor-vacuum.index') }}" class="text-xs text-neutral-500 hover:underline">Reset</a>
                    @endif
                </div>
            </form>

            <div class="flex flex-wrap items-center gap-2">
                <x-button variant="secondary" href="{{ route('reliability.pm-motor-vacuum.history') }}">Histori &amp; Reporting</x-button>
                @can('export', \App\Models\VacuumMotor::class)
                    <x-button variant="secondary" href="{{ route('reliability.pm-motor-vacuum.export') }}">Export XLSX</x-button>
                @endcan
                @can('import', \App\Models\VacuumMotor::class)
                    <form method="POST" action="{{ route('reliability.pm-motor-vacuum.import') }}" enctype="multipart/form-data">
                        @csrf
                        <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-md border border-neutral-300 bg-white px-3.5 py-2 text-sm font-medium text-neutral-700 shadow-xs transition hover:bg-neutral-50">
                            Import Motor XLSX/CSV
                            <input type="file" name="file" accept=".xlsx,.csv,.txt" class="hidden" onchange="this.form.requestSubmit()">
                        </label>
                    </form>
                @endcan
            </div>
        </div>

        {{-- Main Table --}}
        <div class="overflow-x-auto rounded-lg border border-neutral-200 bg-white shadow-md">
            <table class="min-w-full divide-y divide-neutral-200 text-sm">
                <thead class="bg-neutral-50 text-left text-xs font-semibold uppercase tracking-wide text-neutral-500">
                    <tr>
                        <th class="px-4 py-2.5">No. Motor Vacuum</th>
                        <th class="px-4 py-2.5">Lokasi Pemasangan (No. Mesin)</th>
                        <th class="px-4 py-2.5">Status Motor</th>
                        <th class="px-4 py-2.5">Last PM Date</th>
                        <th class="px-4 py-2.5">Next PM Date</th>
                        <th class="px-4 py-2.5">PM Status</th>
                        <th class="px-4 py-2.5">Remaining Time</th>
                        <th class="px-4 py-2.5 text-right">Action / Detail</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100">
                    @forelse ($motors as $motor)
                        @php $pmStatus = $motor->pmStatus($today); @endphp
                        <tr class="hover:bg-neutral-50">
                            <td class="whitespace-nowrap px-4 py-2.5 font-semibold text-neutral-900">{{ $motor->motor_no }}</td>
                            <td class="whitespace-nowrap px-4 py-2.5 text-neutral-700">{{ $motor->machine_no ?: ($motor->status === 'SPARE' ? 'Workshop / Spare' : '-') }}</td>
                            <td class="whitespace-nowrap px-4 py-2.5">
                                <span class="inline-flex rounded border px-2 py-0.5 text-xs font-semibold {{ $motorBadge($motor->status) }}">{{ $motor->status }}</span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-2.5 text-neutral-600">{{ $motor->last_pm_date?->format('d M Y') ?? '-' }}</td>
                            <td class="whitespace-nowrap px-4 py-2.5 text-neutral-800 font-medium">
                                {{ $motor->status === 'OFF' ? '-' : ($motor->next_pm_date?->format('d M Y') ?? '-') }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-2.5">
                                @if ($pmStatus)
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $pmBadge($pmStatus) }}">{{ $pmStatus }}</span>
                                @else
                                    <span class="text-neutral-400">-</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-2.5 text-neutral-700">{{ $motor->remainingTimeLabel($today) }}</td>
                            <td class="whitespace-nowrap px-4 py-2.5 text-right">
                                <a href="{{ route('reliability.pm-motor-vacuum.show', $motor) }}"
                                   class="inline-flex items-center rounded-md border border-brand-300 bg-brand-50 px-2.5 py-1 text-xs font-medium text-brand-700 hover:bg-brand-100">
                                    {{ $motor->isPmActionable($today) ? 'Proses PM' : 'Detail' }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-10 text-center text-neutral-500">
                                Belum ada data motor vacuum. Silakan impor database awal motor vacuum (format .xlsx) oleh Administrator.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
