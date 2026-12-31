<x-app-layout>
    <x-slot name="header">Reliability — Inspeksi Belt LL BFOLD</x-slot>

    <div class="mx-auto max-w-6xl space-y-4">
        <a href="{{ route('reliability.belt-ll-bfold.index', ['view' => $backView]) }}" class="text-sm font-medium text-brand-700 hover:underline">← Kembali ke dashboard</a>

        @if (session('status'))
            <div class="glass-card rounded-xl px-4 py-3 text-sm text-success-800">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="glass-card rounded-xl border border-danger-300 px-4 py-3 text-sm text-danger-800">
                <ul class="list-disc space-y-1 pl-4">
                    @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif

        <section class="glass-hero rounded-2xl p-5">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-brand-700">Siklus #{{ $cycleMachine->cycle->cycle_number }}</p>
                    <h1 class="mt-1 text-2xl font-bold text-neutral-900">{{ $cycleMachine->machine_no }} <span class="text-lg font-medium text-neutral-600">· {{ $cycleMachine->machine_type }}</span></h1>
                    <p class="mt-1 text-sm text-neutral-600">Belt: {{ $cycleMachine->belt_used ?: 'Belum diisi di Master Data' }}</p>
                </div>
                <span class="rounded-full px-3 py-1.5 text-sm font-bold {{ $cycleMachine->status === 'OPEN' ? 'bg-amber-100/80 text-amber-800' : 'bg-success-100/80 text-success-800' }}">{{ $cycleMachine->status }}</span>
            </div>
            <div class="mt-4 grid gap-3 text-sm sm:grid-cols-3">
                <div class="rounded-xl bg-white/45 p-3"><span class="block text-xs text-neutral-500">PIC Action</span><strong>{{ $cycleMachine->pic_name ?? auth()->user()->name }}</strong></div>
                <div class="rounded-xl bg-white/45 p-3"><span class="block text-xs text-neutral-500">Tanggal Inspeksi</span><strong>{{ $cycleMachine->inspected_at?->format('d M Y') ?? now()->format('d M Y') }}</strong></div>
                <div class="rounded-xl bg-white/45 p-3"><span class="block text-xs text-neutral-500">Standar tension</span><strong>Nilai diambil dari snapshot Master Data siklus ini</strong></div>
            </div>
        </section>

        <form method="POST" action="{{ route('reliability.belt-ll-bfold.action.store', $cycleMachine) }}" class="space-y-4">
            @csrf
            @foreach (collect($items)->groupBy('section') as $section => $sectionItems)
                <section class="glass-card rounded-2xl p-4 sm:p-5">
                    <h2 class="mb-4 text-base font-bold text-neutral-900">{{ $section }}</h2>
                    <div class="grid gap-4 md:grid-cols-2">
                        @foreach ($sectionItems as $item)
                            @php
                                $code = $item['code'];
                                $current = $cycleMachine->inspection_data[$code] ?? [];
                                $standard = $standards[$code] ?? $item['standard'] ?? 'Belum tersedia';
                            @endphp
                            <fieldset class="rounded-xl border border-white/70 bg-white/35 p-3">
                                <legend class="px-1 text-sm font-semibold text-neutral-800">{{ $item['label'] }}</legend>
                                @if ($item['input_type'] === 'number')
                                    <p class="mb-2 text-xs text-neutral-600">Standar frekuensi: <strong>{{ $standard }}</strong></p>
                                @elseif (! empty($item['standard']))
                                    <p class="mb-2 text-xs text-neutral-600">Standar: {{ $item['standard'] }}</p>
                                @endif
                                <div class="grid grid-cols-2 gap-3">
                                    @foreach (['before' => 'Before', 'after' => 'After'] as $side => $sideLabel)
                                        <div>
                                            <label class="mb-1 block text-xs font-medium text-neutral-600">{{ $sideLabel }}</label>
                                            @if ($readOnly)
                                                <div class="rounded-lg border border-white/70 bg-white/55 px-3 py-2 text-sm">
                                                    {{ $current[$side] ?? '—' }}
                                                </div>
                                            @elseif ($item['input_type'] === 'select')
                                                <select name="inspection[{{ $code }}][{{ $side }}]" required class="w-full rounded-lg text-sm">
                                                    <option value="">Pilih kondisi</option>
                                                    @foreach ($item['options'] ?? [] as $option)
                                                        <option value="{{ $option }}" @selected(old("inspection.{$code}.{$side}", $current[$side] ?? '') === $option)>{{ $option }}</option>
                                                    @endforeach
                                                </select>
                                            @else
                                                <input type="number" step="any" min="0" inputmode="decimal" required
                                                       name="inspection[{{ $code }}][{{ $side }}]"
                                                       value="{{ old("inspection.{$code}.{$side}", $current[$side] ?? '') }}"
                                                       class="w-full rounded-lg text-sm" placeholder="Masukkan angka">
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </fieldset>
                        @endforeach
                    </div>
                </section>
            @endforeach

            <section class="glass-card rounded-2xl p-4 sm:p-5">
                <h2 class="mb-4 text-base font-bold text-neutral-900">Informasi Tindakan</h2>
                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label for="order_number" class="mb-1 block text-sm font-medium text-neutral-700">Order Number</label>
                        @if ($readOnly)
                            <div class="rounded-lg border border-white/70 bg-white/55 px-3 py-2 text-sm">{{ $cycleMachine->order_number ?: '—' }}</div>
                        @else
                            <input id="order_number" name="order_number" maxlength="100" value="{{ old('order_number') }}" class="w-full rounded-lg text-sm">
                        @endif
                    </div>
                    <div>
                        <label for="action_note" class="mb-1 block text-sm font-medium text-neutral-700">Action Note</label>
                        @if ($readOnly)
                            <div class="min-h-10 rounded-lg border border-white/70 bg-white/55 px-3 py-2 text-sm">{{ $cycleMachine->action_note ?: '—' }}</div>
                        @else
                            <textarea id="action_note" name="action_note" rows="2" class="w-full rounded-lg text-sm">{{ old('action_note') }}</textarea>
                        @endif
                    </div>
                </div>
                @unless ($readOnly)
                    <div class="mt-5 flex justify-end">
                        <button type="submit" class="glass-btn glass-btn--primary rounded-xl px-5 py-2.5 text-sm font-bold">Simpan Inspeksi</button>
                    </div>
                @endunless
            </section>
        </form>
    </div>
</x-app-layout>
