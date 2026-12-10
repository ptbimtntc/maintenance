<x-app-layout>
    <x-slot name="header">Shift Comm</x-slot>

    <div class="space-y-4">
        @if (session('status'))
            <div class="rounded-md bg-success-50 px-4 py-3 text-sm text-success-800">{{ session('status') }}</div>
        @endif

        @if (session('import_errors'))
            <div class="rounded-md bg-danger-50 px-4 py-3 text-sm text-danger-800">{{ session('import_errors') }}</div>
        @endif

        @if ($errors->any())
            <div class="rounded-md bg-danger-50 px-4 py-3 text-sm text-danger-800">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (count($repeatWarnings) > 0)
            @php
                $rollingDays = \App\Models\ShiftComm::repeatWindowDays();
            @endphp
            <div x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false" class="relative">
                <button type="button" @click="open = !open" :aria-expanded="open" class="flex w-full items-center justify-between gap-2 rounded-md border border-warning-300 bg-warning-50 px-4 py-2.5 text-left text-sm font-semibold text-warning-800 hover:bg-warning-100/70 transition shadow-sm">
                    <span>⚠️ Peringatan Problem Berulang TS (Rolling {{ $rollingDays }} hari)</span>
                    <svg class="h-4 w-4 shrink-0 transition-transform duration-200" :class="open && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div x-show="open"
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 -translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     x-transition:leave="transition ease-in duration-100"
                     x-transition:leave-start="opacity-100 translate-y-0"
                     x-transition:leave-end="opacity-0 -translate-y-1"
                     x-cloak
                     class="absolute left-0 right-0 z-50 mt-1.5 space-y-3 rounded-md border border-warning-300 bg-white p-4 text-sm text-neutral-800 shadow-xl ring-1 ring-black/5">
                    <p class="text-neutral-700">
                        Mesin-mesin di bawah ini telah mengalami problem Torsion Shaft berulang dalam {{ $rollingDays }} hari terakhir dan perlu dilakukan pengecekan/tindakan lanjutan.
                        <span class="block mt-0.5 text-xs text-neutral-500">Klik pada nomor mesin untuk langsung melihat daftar rincian record laporan problem di tabel utama.</span>
                    </p>

                    <ul class="space-y-1.5 font-semibold text-warning-900">
                        @foreach ($repeatWarnings as $warning)
                            <li>
                                <a href="{{ route('shift-comm.index', ['q' => $warning['machine'], 'torsion' => '1']) }}"
                                   class="group inline-flex flex-wrap items-center gap-2 rounded-md px-2.5 py-1 text-sm font-semibold text-warning-900 hover:bg-warning-100 hover:text-brand-700 transition">
                                    <span>• Mesin {{ $warning['machine'] }} ({{ $warning['count'] }}x Problem)</span>
                                    <span class="text-xs font-normal text-neutral-600">({{ $warning['first']->format('d M Y') }} s/d {{ $warning['last']->format('d M Y') }})</span>
                                    <span class="inline-flex items-center gap-1 text-xs font-medium text-brand-600 group-hover:underline">
                                        Lihat di tabel &rarr;
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        <div class="flex flex-wrap items-end justify-between gap-3">
            <form method="GET" action="{{ route('shift-comm.index') }}" class="flex flex-wrap items-end gap-2.5">
                <div>
                    <label class="block text-[11px] font-medium text-neutral-500">Date</label>
                    <input type="date" name="date" value="{{ $filters['date'] }}" onchange="this.form.submit()" class="mt-0.5 block rounded-md border-neutral-300 text-sm">
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-neutral-500">Shift</label>
                    <div class="mt-0.5 w-40">
                        <x-multi-select-filter name="shift" label="All Shifts"
                            :options="\App\Models\ShiftComm::SHIFTS" :selected="$filters['shift']" />
                    </div>
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-neutral-500">Search</label>
                    <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="ID, machine, construction, problem" class="mt-0.5 block w-64 rounded-md border-neutral-300 text-sm">
                </div>
                <div class="self-start pt-[1.125rem]">
                    <x-filter-panel label="TS filter" :active-count="count($filters['torsion']) + count($filters['relay'])">
                        <div class="flex flex-wrap items-end gap-2.5">
                        <div class="w-40">
                            <label class="block text-[11px] font-medium text-neutral-500">Torsion Shaft</label>
                            <div class="mt-0.5">
                                <x-multi-select-filter name="torsion" label="Semua"
                                    :options="['1' => 'YA', '0' => 'TIDAK']" :selected="$filters['torsion']" />
                            </div>
                        </div>
                        <div class="w-48">
                            <label class="block text-[11px] font-medium text-neutral-500">Estafet Torsion Shaft</label>
                            <div class="mt-0.5">
                                <x-multi-select-filter name="relay" label="Semua"
                                    :options="\App\Models\ShiftComm::TORSION_RELAY_STATUSES" :selected="$filters['relay']" />
                            </div>
                        </div>
                        </div>
                    </x-filter-panel>
                </div>
                <x-secondary-button type="submit">Filter</x-secondary-button>
                @if (array_filter($filters))
                    <a href="{{ route('shift-comm.index') }}" class="py-2 text-sm text-neutral-500 hover:underline">Reset</a>
                @endif
            </form>
            <div class="flex flex-wrap items-center gap-2">
                @can('export', \App\Models\ShiftComm::class)
                    <x-button variant="secondary" href="{{ route('shift-comm.export', request()->query()) }}">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5" />
                        </svg>
                        Export XLSX
                    </x-button>
                @endcan

                @can('import', \App\Models\ShiftComm::class)
                    <form method="POST" action="{{ route('shift-comm.import') }}" enctype="multipart/form-data">
                        @csrf
                        <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-md border border-neutral-300 bg-white px-3.5 py-2 text-sm font-medium text-neutral-700 shadow-xs transition hover:bg-neutral-50">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-4.5L12 16.5m0 0 4.5-4.5M12 16.5V3" />
                            </svg>
                            Import XLSX
                            <input type="file" name="file" accept=".xlsx" class="hidden" onchange="this.form.requestSubmit()">
                        </label>
                    </form>
                @endcan

                <a href="{{ route('shift-comm.create') }}"><x-primary-button type="button">+ New Shift Comm</x-primary-button></a>
            </div>
        </div>

        <div class="overflow-x-auto rounded-lg border border-neutral-200 bg-white shadow-md">
            <table class="min-w-full divide-y divide-neutral-200 text-sm">
                <thead class="bg-neutral-50 text-left text-xs font-semibold uppercase tracking-wide text-neutral-500">
                    <tr>
                        <th class="px-4 py-2">ID</th>
                        <th class="px-4 py-2">Date</th>
                        <th class="px-4 py-2">Shift</th>
                        <th class="px-4 py-2">Team</th>
                        <th class="px-4 py-2">Machine No.</th>
                        <th class="px-4 py-2">Machine Type</th>
                        <th class="px-4 py-2">Problem</th>
                        <th class="px-4 py-2">Construction</th>
                        <th class="px-4 py-2">Torsion Shaft</th>
                        <th class="px-4 py-2 text-right">Length (m)</th>
                        <th class="px-4 py-2"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100">
                    @forelse ($comms as $comm)
                        <tr class="hover:bg-neutral-50">
                            <td class="whitespace-nowrap px-4 py-2 font-medium"><a href="{{ route('shift-comm.show', $comm) }}" class="text-brand-700 hover:underline">{{ $comm->comm_number }}</a></td>
                            <td class="whitespace-nowrap px-4 py-2">{{ $comm->comm_date->format('d M Y') }}</td>
                            <td class="whitespace-nowrap px-4 py-2">{{ $comm->shiftName() }}</td>
                            <td class="px-4 py-2">{{ $comm->team }}</td>
                            <td class="px-4 py-2 font-medium">{{ $comm->machine_no }}</td>
                            <td class="px-4 py-2 text-neutral-600">{{ $comm->machine_type ?: '-' }}</td>
                            <td class="max-w-xs truncate px-4 py-2 text-neutral-600">{{ $comm->problem }}</td>
                            <td class="px-4 py-2">{{ $comm->construction }}</td>
                            <td class="whitespace-nowrap px-4 py-2">{{ $comm->is_torsion_shaft ? 'YA - '.$comm->torsionRelayLabel() : ($comm->is_torsion_shaft === null ? '' : 'TIDAK') }}</td>
                            <td class="px-4 py-2 text-right">{{ $comm->length_m !== null ? number_format($comm->length_m) : '' }}</td>
                            <td class="whitespace-nowrap px-4 py-2 text-right">
                                @can('delete', $comm)
                                    <form method="POST" action="{{ route('shift-comm.destroy', $comm) }}" data-confirm="Delete this Shift Comm entry?" class="inline">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="rounded-md border border-danger-300 px-2 py-1 text-xs text-danger-700 hover:bg-danger-50">Delete</button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="px-4 py-6 text-center text-neutral-500">No Shift Comm entries found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $comms->links() }}
    </div>
</x-app-layout>
