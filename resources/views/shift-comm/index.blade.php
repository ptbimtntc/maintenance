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

        {{-- Desktop (lg+): compact fixed layout that fits the screen width, long text wraps instead of scrolling. Smaller screens keep horizontal scroll. --}}
        <div class="overflow-x-auto rounded-lg border border-neutral-200 bg-white shadow-md lg:overflow-x-visible">
            <table class="w-full min-w-[960px] text-sm lg:min-w-0 lg:table-fixed lg:text-[13px]">
                <thead class="sticky top-0 z-10 border-b border-neutral-200 bg-neutral-50 text-left text-[11px] font-semibold uppercase tracking-wide text-neutral-500">
                    <tr>
                        <th class="px-3 py-2.5 lg:w-[9%] lg:px-2">ID</th>
                        <th class="px-3 py-2.5 lg:w-[11%] lg:px-2">Date / Shift</th>
                        <th class="px-3 py-2.5 lg:w-[6%] lg:px-2">Team</th>
                        <th class="px-3 py-2.5 lg:w-[8%] lg:px-2">Machine</th>
                        <th class="px-3 py-2.5 lg:w-[14%] lg:px-2">Problem</th>
                        <th class="px-3 py-2.5 lg:w-[16%] lg:px-2">Progress</th>
                        <th class="px-3 py-2.5 lg:w-[11%] lg:px-2">Construction</th>
                        <th class="px-3 py-2.5 lg:w-[10%] lg:px-2">Torsion Shaft</th>
                        <th class="px-3 py-2.5 text-right lg:w-[7%] lg:px-2">Length (m)</th>
                        <th class="px-3 py-2.5 text-right lg:w-[8%] lg:px-2">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100">
                    @forelse ($comms as $comm)
                        <tr class="align-top transition-colors odd:bg-white even:bg-neutral-50/50 hover:bg-brand-50/40">
                            <td class="break-words px-3 py-2.5 lg:px-2">
                                <a href="{{ route('shift-comm.show', $comm) }}" class="font-semibold text-brand-700 hover:underline">{{ $comm->comm_number }}</a>
                            </td>
                            <td class="px-3 py-2.5 lg:px-2">
                                <div class="whitespace-nowrap font-medium text-neutral-800">{{ $comm->comm_date->format('d M Y') }}</div>
                                <span class="mt-0.5 inline-block rounded bg-neutral-100 px-1.5 py-0.5 text-[11px] font-medium text-neutral-600">{{ $comm->shiftName() }}</span>
                            </td>
                            <td class="break-words px-3 py-2.5 text-neutral-700 lg:px-2">{{ $comm->team }}</td>
                            <td class="break-words px-3 py-2.5 lg:px-2">
                                <div class="font-semibold text-neutral-900">{{ $comm->machine_no }}</div>
                                <div class="text-xs text-neutral-500">{{ $comm->machine_type ?: '-' }}</div>
                            </td>
                            <td class="px-3 py-2.5 text-neutral-700 lg:px-2"><div class="line-clamp-2 break-words" title="{{ $comm->problem }}">{{ $comm->problem }}</div></td>
                            <td class="px-3 py-2.5 text-neutral-700 lg:px-2"><div class="line-clamp-2 [overflow-wrap:anywhere]" title="{{ $comm->progress }}">{{ $comm->progress ?: '-' }}</div></td>
                            <td class="px-3 py-2.5 text-neutral-700 lg:px-2"><div class="line-clamp-2 [overflow-wrap:anywhere]" title="{{ $comm->construction }}">{{ $comm->construction ?: '-' }}</div></td>
                            <td class="px-3 py-2.5 lg:px-2">
                                @if ($comm->is_torsion_shaft)
                                    <span class="inline-block rounded-full bg-danger-50 px-2 py-0.5 text-[11px] font-semibold text-danger-700 ring-1 ring-inset ring-danger-200">YA - {{ $comm->torsionRelayLabel() }}</span>
                                @elseif ($comm->is_torsion_shaft === false)
                                    <span class="inline-block rounded-full bg-neutral-100 px-2 py-0.5 text-[11px] font-medium text-neutral-500">TIDAK</span>
                                @endif
                            </td>
                            <td class="px-3 py-2.5 text-right tabular-nums text-neutral-700 lg:px-2">{{ $comm->length_m !== null ? number_format($comm->length_m) : '' }}</td>
                            <td class="px-3 py-2.5 lg:px-2">
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('shift-comm.show', $comm) }}" title="View" aria-label="View" class="rounded-md p-1.5 text-neutral-500 hover:bg-neutral-100 hover:text-brand-700">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
                                    </a>
                                    @can('update', $comm)
                                        <a href="{{ route('shift-comm.edit', $comm) }}" title="Edit" aria-label="Edit" class="rounded-md p-1.5 text-neutral-500 hover:bg-neutral-100 hover:text-brand-700">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125"/></svg>
                                        </a>
                                    @endcan
                                    @can('delete', $comm)
                                        <form method="POST" action="{{ route('shift-comm.destroy', $comm) }}" data-confirm="Delete this Shift Comm entry?" class="inline">
                                            @csrf @method('DELETE')
                                            <button type="submit" title="Delete" aria-label="Delete" data-action="delete" class="rounded-md p-1.5 text-danger-500 hover:bg-danger-50 hover:text-danger-700">
                                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/></svg>
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-4 py-12 text-center">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="mx-auto h-10 w-10 text-neutral-300"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z"/></svg>
                                <p class="mt-2 text-sm text-neutral-500">No Shift Comm entries found.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $comms->links() }}
    </div>
</x-app-layout>
