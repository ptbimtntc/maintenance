<x-app-layout>
    <x-slot name="header">Reliability — PM C&amp;B Inspection – Belt LL BFOLD (36 Week)</x-slot>

    <div class="space-y-4">
        @if (session('status'))
            <div class="glass-card rounded-xl px-4 py-3 text-sm text-success-800">{{ session('status') }}</div>
        @endif

        <section class="glass-hero rounded-2xl p-5 sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-brand-700">Reliability / Preventive Maintenance</p>
                    <h1 class="mt-1 text-xl font-bold text-neutral-900">Belt LL BFOLD</h1>
                    <p class="mt-1 text-sm text-neutral-600">Inspeksi global setiap 36 minggu, dengan histori tersimpan terpisah per siklus.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('reliability.belt-ll-bfold.index', ['view' => 'current']) }}"
                       class="glass-btn rounded-lg px-3 py-2 text-sm font-semibold {{ $viewMode === 'current' ? 'glass-btn--primary' : 'glass-btn--secondary' }}">Siklus Berjalan</a>
                    <a href="{{ route('reliability.belt-ll-bfold.index', ['view' => 'history']) }}"
                       class="glass-btn rounded-lg px-3 py-2 text-sm font-semibold {{ $viewMode === 'history' ? 'glass-btn--primary' : 'glass-btn--secondary' }}">Histori / Arsip</a>
                    @can('master-data.manage')
                        <a href="{{ route('reliability.master-data.index', ['tab' => 'belt-bfold']) }}" class="glass-btn glass-btn--secondary rounded-lg px-3 py-2 text-sm font-semibold">Master Data</a>
                    @endcan
                </div>
            </div>
            <div class="mt-4 flex flex-wrap gap-x-6 gap-y-2 text-sm text-neutral-600">
                @if ($currentCycle)
                    <span>Siklus berjalan: <strong class="text-neutral-900">#{{ $currentCycle->cycle_number }}</strong></span>
                    <span>{{ $currentCycle->start_date->format('d M Y') }} – {{ $currentCycle->end_date->format('d M Y') }}</span>
                @else
                    <span>Siklus pertama dijadwalkan mulai <strong class="text-neutral-900">{{ \Illuminate\Support\Carbon::parse($nextStartDate)->format('d M Y') }}</strong>.</span>
                    <span>Master mesin dapat disiapkan sebelum siklus dimulai.</span>
                @endif
            </div>
        </section>

        <section class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <article class="glass-kpi glass-kpi--blue rounded-2xl p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-neutral-600">Total Mesin</p>
                <p class="mt-2 text-3xl font-bold text-neutral-900">{{ number_format($summary['total']) }}</p>
            </article>
            <article class="glass-kpi glass-kpi--amber rounded-2xl p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-neutral-600">OPEN</p>
                <p class="mt-2 text-3xl font-bold text-amber-800">{{ number_format($summary['open']) }}</p>
            </article>
            <article class="glass-kpi glass-kpi--green rounded-2xl p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-neutral-600">FINISHED</p>
                <p class="mt-2 text-3xl font-bold text-success-800">{{ number_format($summary['finished']) }}</p>
            </article>
            <article class="glass-kpi glass-kpi--slate rounded-2xl p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-neutral-600">History Siklus Lalu</p>
                @if ($lastCycle)
                    <p class="mt-2 text-lg font-bold text-neutral-900">Siklus #{{ $lastCycle->cycle_number }}</p>
                    <p class="text-xs text-neutral-600">{{ $lastCycle->machines_count }} mesin · {{ $lastCycle->start_date->format('d M Y') }}</p>
                @else
                    <p class="mt-2 text-lg font-bold text-neutral-700">Belum tersedia</p>
                @endif
            </article>
        </section>

        <section class="glass-card rounded-2xl p-4">
            <form method="GET" action="{{ route('reliability.belt-ll-bfold.index') }}" class="flex flex-wrap items-end gap-3">
                <input type="hidden" name="view" value="{{ $viewMode }}">
                @if ($viewMode === 'history')
                    <div>
                        <label for="cycle" class="mb-1 block text-xs font-medium text-neutral-600">Siklus</label>
                        <select id="cycle" name="cycle" class="rounded-lg text-sm">
                            @foreach ($previousCycles as $cycle)
                                <option value="{{ $cycle->id }}" @selected($selectedCycle?->id === $cycle->id)>
                                    Siklus #{{ $cycle->cycle_number }} · {{ $cycle->start_date->format('d M Y') }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div>
                    <label for="machine_no" class="mb-1 block text-xs font-medium text-neutral-600">No. Mesin</label>
                    <input id="machine_no" name="machine_no" value="{{ $filters['machine_no'] }}" class="rounded-lg text-sm" placeholder="Cari No. Mesin">
                </div>
                <div>
                    <label for="status" class="mb-1 block text-xs font-medium text-neutral-600">Status</label>
                    <select id="status" name="status" class="rounded-lg text-sm">
                        <option value="">Semua</option>
                        <option value="OPEN" @selected($filters['status'] === 'OPEN')>OPEN</option>
                        <option value="FINISHED" @selected($filters['status'] === 'FINISHED')>FINISHED</option>
                    </select>
                </div>
                <div>
                    <label for="sort" class="mb-1 block text-xs font-medium text-neutral-600">Sorting</label>
                    <select id="sort" name="sort" class="rounded-lg text-sm">
                        <option value="machine_no" @selected($filters['sort'] === 'machine_no')>No. Mesin A–Z</option>
                        <option value="machine_no_desc" @selected($filters['sort'] === 'machine_no_desc')>No. Mesin Z–A</option>
                        <option value="inspected_at" @selected($filters['sort'] === 'inspected_at')>Tanggal inspeksi lama</option>
                        <option value="inspected_at_desc" @selected($filters['sort'] === 'inspected_at_desc')>Tanggal inspeksi baru</option>
                    </select>
                </div>
                <button type="submit" class="glass-btn glass-btn--secondary rounded-lg px-4 py-2 text-sm font-semibold">Filter</button>
                <a href="{{ route('reliability.belt-ll-bfold.index', ['view' => $viewMode]) }}" class="text-sm text-neutral-500 hover:underline">Reset</a>
                <a href="{{ route('reliability.belt-ll-bfold.export', request()->query()) }}" class="glass-btn glass-btn--secondary ml-auto rounded-lg px-4 py-2 text-sm font-semibold">Export Excel</a>
            </form>
        </section>

        @if ($viewMode === 'history' && ! $selectedCycle)
            <div class="glass-card rounded-2xl p-8 text-center text-sm text-neutral-600">Belum ada histori siklus inspeksi.</div>
        @elseif ($viewMode === 'current' && ! $currentCycle)
            <div class="glass-card rounded-2xl p-8 text-center">
                <p class="font-semibold text-neutral-800">Siklus inspeksi belum dimulai.</p>
                <p class="mt-1 text-sm text-neutral-600">Siklus pertama dimulai pada {{ \Illuminate\Support\Carbon::parse($nextStartDate)->format('d M Y') }}.</p>
            </div>
        @else
            <section class="glass-card overflow-hidden rounded-2xl">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-white/60 px-4 py-3">
                    <h2 class="font-semibold text-neutral-900">
                        {{ $viewMode === 'history' ? 'Arsip' : 'Daftar Inspeksi' }} · Siklus #{{ $selectedCycle->cycle_number }}
                    </h2>
                    <span class="text-xs text-neutral-600">{{ $selectedCycle->start_date->format('d M Y') }} – {{ $selectedCycle->end_date->format('d M Y') }} · {{ $machines->count() }} mesin</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-white/60 text-xs">
                        <thead class="bg-white/35 text-left font-semibold uppercase tracking-wide text-neutral-600">
                            <tr>
                                <th class="whitespace-nowrap px-3 py-3">Status</th>
                                <th class="whitespace-nowrap px-3 py-3">No. Mesin</th>
                                <th class="whitespace-nowrap px-3 py-3">Tipe Mesin / Belt</th>
                                @foreach ($selectedCycle->inspection_items_snapshot ?? [] as $item)
                                    <th class="whitespace-nowrap px-3 py-3">{{ $item['label'] }} Before</th>
                                    <th class="whitespace-nowrap px-3 py-3">{{ $item['label'] }} After</th>
                                @endforeach
                                <th class="whitespace-nowrap px-3 py-3">PIC / Tanggal</th>
                                <th class="whitespace-nowrap px-3 py-3">Order Number</th>
                                <th class="whitespace-nowrap px-3 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/50">
                            @forelse ($machines as $machine)
                                <tr class="transition hover:bg-white/40">
                                    <td class="whitespace-nowrap px-3 py-3">
                                        <span class="rounded-full px-2.5 py-1 font-semibold {{ $machine->status === 'OPEN' ? 'bg-amber-100/80 text-amber-800' : 'bg-success-100/80 text-success-800' }}">{{ $machine->status }}</span>
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3 font-semibold text-neutral-900">{{ $machine->machine_no }}</td>
                                    <td class="whitespace-nowrap px-3 py-3 text-neutral-700">{{ $machine->machine_type }}<span class="block text-neutral-500">{{ $machine->belt_used ?: 'Belt belum diisi' }}</span></td>
                                    @foreach ($selectedCycle->inspection_items_snapshot ?? [] as $item)
                                        <td class="whitespace-nowrap px-3 py-3">{{ $machine->inspection_data[$item['code']]['before'] ?? '—' }}</td>
                                        <td class="whitespace-nowrap px-3 py-3">{{ $machine->inspection_data[$item['code']]['after'] ?? '—' }}</td>
                                    @endforeach
                                    <td class="whitespace-nowrap px-3 py-3">{{ $machine->pic_name ?: '—' }}<span class="block text-neutral-500">{{ $machine->inspected_at?->format('d M Y') ?? '—' }}</span></td>
                                    <td class="whitespace-nowrap px-3 py-3">{{ $machine->order_number ?: '—' }}</td>
                                    <td class="whitespace-nowrap px-3 py-3 text-right">
                                        <a href="{{ route('reliability.belt-ll-bfold.action', $machine) }}" class="glass-btn glass-btn--secondary rounded-lg px-3 py-1.5 font-semibold">
                                            {{ $machine->status === 'OPEN' && $viewMode === 'current' ? 'Action' : 'Detail' }}
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="{{ 7 + count($selectedCycle->inspection_items_snapshot ?? []) * 2 }}" class="px-4 py-10 text-center text-neutral-500">Tidak ada mesin yang sesuai filter pada siklus ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>
</x-app-layout>
