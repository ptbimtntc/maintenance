<x-app-layout>
    @php
        // Back keeps the list's filters when you came from it.
        $backUrl = str_starts_with(url()->previous(), route('safety.lototo.history')) && url()->previous() !== url()->current()
            ? url()->previous()
            : route('safety.lototo.history');
    @endphp

    <x-slot name="header">
        <div class="flex w-full items-center gap-4">
            @include('safety.lototo._back-button', ['href' => $backUrl, 'label' => 'Kembali ke History'])
            <span class="min-w-0 truncate">Detail Aktivitas LOTOTO</span>
        </div>
    </x-slot>

    @php
        $time = fn ($value) => \App\Models\LototoActivity::localTimeFromUtc($value)?->format('d M Y H:i');
        $stamp = fn ($value) => $value ? \App\Models\LototoActivity::localTime(\Illuminate\Support\Carbon::parse($value))->format('d M Y H:i') : null;
        $isIn = $activity->status === 'in_progress';
        $facts = array_filter([
            'Status' => $isIn ? 'IN (berjalan)' : 'Selesai (OUT)',
            'Hasil OUT' => $activity->outcome === 'outstanding' ? 'Outstanding (dilanjutkan gembok spare)' : ($activity->outcome === 'finish' ? 'Finish' : null),
            'IN' => $time($activity->started_at),
            'OUT' => $time($activity->ended_at),
            'Gembok spare mulai' => $stamp(data_get($activity->out_details, 'spare_started_at')),
            'Gembok spare selesai' => $stamp(data_get($activity->out_details, 'spare_ended_at')),
            'Business Unit' => $board->businessUnit?->name,
            'NIK' => $activity->employee->employee_number,
            'Supervisor' => $activity->employee->supervisor?->full_name,
        ], fn ($value) => filled($value));
    @endphp

    <div class="lototo-history mx-auto max-w-4xl space-y-4">
        <div class="page-toolbar flex flex-wrap items-center gap-2">
            <p class="min-w-0 flex-1 text-sm text-neutral-500">Hanya baca &middot; waktu WIB</p>
            @if ($linked)
                <x-button variant="secondary" size="sm" href="{{ route('safety.lototo.history.show', $linked) }}">
                    {{ $linked->spare_lock_id ? 'Lihat lanjutan di gembok spare' : 'Lihat aktivitas pribadi asal' }}
                </x-button>
            @endif
        </div>

        <dl class="history-facts rounded-lg border border-neutral-200 bg-white p-4 shadow-sm">
            @foreach ($facts as $label => $value)
                <div>
                    <dt>{{ $label }}</dt>
                    <dd>{{ $value }}</dd>
                </div>
            @endforeach
        </dl>

        <div class="space-y-4 rounded-lg border border-neutral-200 bg-white p-4 shadow-sm sm:p-5">
            @include('safety.lototo._follow-up-details', ['activity' => $activity])
        </div>
    </div>
</x-app-layout>
