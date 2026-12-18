<x-app-layout>
    <x-slot name="header">Email Log</x-slot>

    <div class="space-y-4">
        <p class="text-sm text-neutral-500">Semua email yang dikirim aplikasi (notifikasi otomatis, pengingat, laporan): penerima, waktu, subjek, isi, dan status pengiriman.</p>

        <div class="grid grid-cols-3 gap-3 sm:max-w-xl">
            @foreach (['sent' => ['Terkirim', 'text-success-700'], 'failed' => ['Gagal', 'text-danger-700'], 'pending' => ['Belum terkonfirmasi', 'text-warning-700']] as $key => [$label, $color])
                <div class="rounded-lg border border-neutral-200 bg-white p-3 shadow-sm">
                    <div class="text-xs text-neutral-500">{{ $label }} (30 hari)</div>
                    <div class="text-xl font-semibold {{ $color }}">{{ $counts[$key] ?? 0 }}</div>
                </div>
            @endforeach
        </div>

        @php
            $filterActiveCount = collect($filters)->filter(fn ($value) => filled($value))->count();
            $field = 'w-full rounded-md border-neutral-300 text-sm';
        @endphp

        <x-floating-filter :active-count="$filterActiveCount">
            <form method="GET" class="grid grid-cols-1 gap-2.5 rounded-lg border border-neutral-200 bg-white p-3 shadow-sm sm:grid-cols-3 lg:grid-cols-6">
                <input type="hidden" name="filtered" value="1">
                <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Cari penerima / subjek" class="{{ $field }} lg:col-span-2">
                <x-multi-select-filter name="status" label="Semua Status"
                    :options="['sent' => 'Terkirim', 'failed' => 'Gagal', 'pending' => 'Belum terkonfirmasi']" :selected="$filters['status']" />
                <x-multi-select-filter name="source" label="Semua Jenis Email" :options="$sourceOptions" :selected="$filters['source']" />
                <input type="date" name="from" value="{{ $filters['from'] }}" title="Dari tanggal" class="{{ $field }}">
                <input type="date" name="until" value="{{ $filters['until'] }}" title="Sampai tanggal" class="{{ $field }}">
                <div class="flex gap-2">
                    <x-button size="sm" type="submit">Filter</x-button>
                    <x-button variant="secondary" size="sm" href="{{ route('email-logs.index', ['reset' => 1]) }}">Reset</x-button>
                </div>
            </form>
        </x-floating-filter>

        <div class="max-h-[70vh] overflow-auto rounded-lg border border-neutral-200 bg-white shadow-md">
            <table class="min-w-full divide-y divide-neutral-200 text-sm">
                <thead class="border-b-2 border-brand-500 bg-brand-50">
                    <tr>
                        @foreach (['Waktu', 'Kepada', 'Subjek', 'Jenis', 'Status', ''] as $h)
                            <th class="sticky top-0 z-10 bg-brand-50 px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-brand-700">{{ $h }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100">
                    @forelse ($logs as $log)
                        <tr class="hover:bg-neutral-50">
                            <td class="whitespace-nowrap px-3 py-2 text-neutral-600">{{ $log->created_at->format('d M Y H:i') }}</td>
                            <td class="max-w-xs px-3 py-2 text-neutral-800">
                                <div class="truncate" title="{{ $log->to }}">{{ $log->to ?? '—' }}</div>
                                @if ($log->cc || $log->bcc)
                                    <div class="truncate text-xs text-neutral-500">{{ $log->cc ? 'CC: '.$log->cc : '' }} {{ $log->bcc ? 'BCC: '.$log->bcc : '' }}</div>
                                @endif
                            </td>
                            <td class="max-w-md px-3 py-2 text-neutral-800">
                                <div class="truncate" title="{{ $log->subject }}">{{ $log->subject ?: '(tanpa subjek)' }}</div>
                                @if ($log->resent_from_id)<div class="text-xs text-accent-700">Kirim ulang dari #{{ $log->resent_from_id }}</div>@endif
                            </td>
                            <td class="whitespace-nowrap px-3 py-2 text-neutral-600">{{ $log->sourceLabel() }}</td>
                            <td class="px-3 py-2">@include('email-logs._status', ['status' => $log->status])</td>
                            <td class="px-3 py-2 text-right"><a href="{{ route('email-logs.show', $log) }}" class="font-medium text-brand-700 hover:underline">Detail</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-10 text-center text-neutral-500">Belum ada email yang tercatat.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $logs->links() }}
    </div>
</x-app-layout>
