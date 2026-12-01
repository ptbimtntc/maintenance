<x-app-layout>
    <x-slot name="header">
        <div class="flex w-full items-center gap-4">
            @include('safety.lototo._back-button', ['href' => route('safety.lototo.index'), 'label' => 'Kembali ke LOTOTO Board'])
            <span class="min-w-0 truncate">LOTOTO History</span>
        </div>
    </x-slot>

    @php
        $isTools = $filters['type'] === 'tools';
        $time = fn ($value) => \App\Models\LototoActivity::localTimeFromUtc($value);
        $duration = function ($start, $end) {
            if (! $start || ! $end) {
                return null;
            }
            $minutes = (int) $start->diffInMinutes($end);

            return intdiv($minutes, 60).' j '.($minutes % 60).' m';
        };
        $query = array_filter(
            ['search' => $filters['search'], 'from' => $filters['from'], 'to' => $filters['to'], 'board' => $filters['board'], 'status' => $filters['status'], 'type' => $filters['type'] === 'locks' ? null : $filters['type']],
            fn ($value) => filled($value),
        );
    @endphp

    <div class="lototo-history space-y-4">
        <div class="page-toolbar flex flex-wrap items-center gap-2">
            <p class="min-w-0 flex-1 text-sm text-neutral-500">
                {{ $activities->total() }} aktivitas tercatat sesuai filter &middot; waktu WIB
            </p>
            <div class="flex flex-wrap gap-1.5" role="group" aria-label="Rentang cepat">
                @foreach ($ranges as $label => [$from, $to])
                    @php $current = $filters['from'] === $from && $filters['to'] === $to; @endphp
                    <a href="{{ route('safety.lototo.history', array_merge($query, ['from' => $from, 'to' => $to])) }}"
                       class="history-chip" @if ($current) aria-current="true" @endif>{{ $label }}</a>
                @endforeach
                <a href="{{ route('safety.lototo.history', \Illuminate\Support\Arr::except($query, ['from', 'to'])) }}"
                   class="history-chip" @if (! $filters['from'] && ! $filters['to']) aria-current="true" @endif>Semua tanggal</a>
            </div>
        </div>

        <form method="GET" action="{{ route('safety.lototo.history') }}" class="history-filters">
            <label class="history-field history-field--search">
                <span>Cari</span>
                <input type="search" name="search" value="{{ $filters['search'] }}" maxlength="100"
                       placeholder="{{ $isTools ? 'Tools, lokasi, atau nama pengguna' : 'No. LOTOTO, nama, NIK, lokasi, pekerjaan, gembok' }}">
            </label>
            <label class="history-field">
                <span>Dari tanggal</span>
                <input type="date" name="from" value="{{ $filters['from'] }}">
            </label>
            <label class="history-field">
                <span>Sampai tanggal</span>
                <input type="date" name="to" value="{{ $filters['to'] }}">
            </label>
            <label class="history-field">
                <span>Business Unit / Board</span>
                <select name="board">
                    <option value="">Semua</option>
                    @foreach ($boards as $board)
                        <option value="{{ $board->id }}" @selected($filters['board'] === $board->id)>{{ $board->businessUnit?->name ?? '—' }} · {{ $board->division_name }}{{ $board->is_active ? '' : ' (nonaktif)' }}</option>
                    @endforeach
                </select>
            </label>
            <label class="history-field">
                <span>Jenis</span>
                <select name="type">
                    <option value="" @selected($filters['type'] === 'locks')>Semua gembok</option>
                    <option value="personal" @selected($filters['type'] === 'personal')>Gembok pribadi</option>
                    <option value="spare" @selected($filters['type'] === 'spare')>Gembok spare</option>
                    <option value="tools" @selected($isTools)>Tools</option>
                </select>
            </label>
            <label class="history-field">
                <span>Status</span>
                <select name="status">
                    <option value="">Semua</option>
                    <option value="in" @selected($filters['status'] === 'in')>IN (berjalan)</option>
                    <option value="closed" @selected($filters['status'] === 'closed')>Selesai (OUT)</option>
                </select>
            </label>
            <div class="history-filters__actions">
                <x-button size="sm" type="submit">Terapkan</x-button>
                <x-button variant="secondary" size="sm" href="{{ route('safety.lototo.history') }}">Reset</x-button>
            </div>
        </form>

        @if ($filters['from'] || $filters['to'])
            <p class="px-1 text-xs text-neutral-500">Filter tanggal menampilkan aktivitas yang berlangsung pada rentang itu, termasuk yang dimulai sebelumnya dan masih berjalan.</p>
        @endif

        <ul class="space-y-2.5">
            @forelse ($activities as $activity)
                @php
                    $start = $time($activity->started_at);
                    $end = $time($activity->ended_at);
                    $isIn = $activity->status === 'in_progress';
                @endphp
                <li class="history-row rounded-lg border border-neutral-200 bg-white shadow-sm">
                    @if ($isTools)
                        <div class="history-row__body">
                            <div class="history-row__who">
                                <span class="history-badge history-badge--tool">{{ $activity->tool?->code ?? 'Tools' }}</span>
                                <div class="min-w-0">
                                    <p class="history-row__name">{{ $activity->tool?->name ?? '—' }}</p>
                                    <p class="history-row__meta">{{ $activity->board?->businessUnit?->name ?? '—' }}</p>
                                </div>
                            </div>
                            <div class="history-row__job">
                                <p class="history-row__location">{{ $activity->location ?: '—' }}</p>
                                <p class="history-row__meta">IN oleh {{ $activity->startedBy?->name ?? '—' }}@if (! $isIn) &middot; OUT oleh {{ $activity->endedBy?->name ?? '—' }}@endif</p>
                            </div>
                    @else
                        @php
                            $employee = $activity->employee;
                            $board = $boardsByCode->get($activity->board);
                            $isSpare = $activity->spare_lock_id !== null;
                        @endphp
                        <a href="{{ route('safety.lototo.history.show', $activity) }}" class="history-row__body">
                            <div class="history-row__who">
                                <span class="history-badge {{ $isSpare && $activity->outcome !== 'outstanding' ? 'history-badge--spare' : '' }}" title="Nomor LOTOTO karyawan">{{ $employee->lototo_number ?: '—' }}</span>
                                <div class="min-w-0">
                                    <p class="history-row__name">{{ $employee->full_name }}</p>
                                    <p class="history-row__meta">NIK {{ $employee->employee_number }} &middot; {{ $board?->businessUnit?->name ?? '—' }}</p>
                                    <p class="history-row__meta">Supervisor: {{ $employee->supervisor?->full_name ?? '—' }}</p>
                                </div>
                            </div>
                            <div class="history-row__job">
                                <p class="history-row__location">{{ $activity->location ?: '—' }}</p>
                                <p class="history-row__description">{{ $activity->activity ?: '—' }}</p>
                                @if ($activity->spareLock)
                                    <p class="history-row__meta">Gembok spare {{ $activity->spareLock->code }}</p>
                                @endif
                                @if ($activity->outcome === 'outstanding')
                                    <p class="history-row__meta">OUT Outstanding &middot; dilanjutkan gembok spare</p>
                                @endif
                            </div>
                    @endif
                            <dl class="history-row__times">
                                <div><dt>IN</dt><dd>{{ $start?->format('d M Y H:i') ?? '—' }}</dd></div>
                                <div><dt>OUT</dt><dd>{{ $end?->format('d M Y H:i') ?? '—' }}</dd></div>
                                <div><dt>Durasi</dt><dd>{{ $duration($start, $end) ?? '—' }}</dd></div>
                            </dl>
                            <span class="history-status {{ $isIn ? 'history-status--in' : '' }}">{{ $isIn ? 'IN' : 'SELESAI' }}</span>
                    @if ($isTools)
                        </div>
                    @else
                        </a>
                    @endif
                </li>
            @empty
                <li class="rounded-lg border border-dashed border-neutral-300 bg-white px-4 py-14 text-center text-sm text-neutral-500">
                    Tidak ada aktivitas LOTOTO yang tercatat untuk filter ini.
                </li>
            @endforelse
        </ul>

        {{ $activities->links('safety.lototo._pagination') }}

        <p class="px-1 text-xs text-neutral-500">Nama, nomor LOTOTO, dan supervisor mengikuti data karyawan saat ini.</p>
    </div>
</x-app-layout>
