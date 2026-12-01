@props([
    'label',
    'value',
    'icon' => null,
    'href' => null,
    'color' => 'slate',
    'chartType' => null,
    'chartLabels' => [],
    'chartValues' => [],
    'chartColors' => [],
    'chartLegend' => false,
    'caption' => null,
])

@php
$colorClasses = [
    'slate' => 'bg-neutral-100 text-neutral-600',
    'blue' => 'bg-accent-50 text-accent-600',
    'green' => 'bg-success-100 text-success-600',
    'amber' => 'bg-warning-100 text-warning-600',
    'red' => 'bg-danger-100 text-danger-600',
    'brand' => 'bg-brand-50 text-brand-600',
][$color] ?? 'bg-neutral-100 text-neutral-600';
@endphp

<div data-reveal @class([
    'glass-card glass-kpi glass-kpi--'.$color.' group relative flex flex-col overflow-hidden rounded-lg border border-neutral-200 border-t-2 border-t-brand-500 bg-white p-4 shadow-sm transition-all duration-200',
    'hover:-translate-y-1 hover:border-brand-300 hover:border-t-brand-500 hover:shadow-lg hover:shadow-brand-500/10' => $href,
])>
    {{-- Soft brand glow that fades in on hover (purely decorative). --}}
    @if ($href)
        <span aria-hidden="true" class="pointer-events-none absolute -right-10 -top-10 h-28 w-28 rounded-full bg-brand-500/10 opacity-0 blur-2xl transition-opacity duration-300 group-hover:opacity-100"></span>
    @endif

    @if ($href)
        <a href="{{ $href }}" class="absolute inset-0 z-10 rounded-lg" aria-label="{{ $label }}"></a>
    @endif

    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="text-xs font-medium leading-snug text-neutral-500">{{ $label }}</p>
            <p data-countup class="mt-1 text-2xl font-semibold tabular-nums text-neutral-900">{{ $value }}</p>
            @if ($caption)
                <p class="mt-0.5 text-[11px] text-neutral-400">{{ $caption }}</p>
            @endif
        </div>
        @if ($icon)
            <span @class([
                'flex h-8 w-8 shrink-0 items-center justify-center rounded-md transition-transform duration-150',
                'group-hover:scale-110 group-hover:-rotate-6' => $href,
                $colorClasses,
            ])>
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}" />
                </svg>
            </span>
        @endif
    </div>

    @if ($chartType)
        <div class="relative mt-3 w-full {{ $chartType === 'bar' ? 'h-20' : ($chartType === 'sparkline' ? 'h-10' : ($chartLegend ? 'h-24' : 'h-14')) }}">
            <canvas
                data-chart
                data-chart-type="{{ $chartType }}"
                data-chart-labels="{{ json_encode($chartLabels) }}"
                data-chart-values="{{ json_encode($chartValues) }}"
                data-chart-colors="{{ json_encode($chartColors) }}"
                data-chart-legend="{{ $chartLegend ? 'true' : 'false' }}"
            ></canvas>
        </div>
    @endif

    @if ($href)
        <span class="relative mt-auto inline-flex items-center gap-1 pt-3 text-xs font-medium text-accent-600 transition-colors group-hover:text-accent-700">
            View details
            <svg class="h-3 w-3 transition-transform group-hover:translate-x-0.5" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M12.293 5.293a1 1 0 011.414 0l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414-1.414L14.586 11H4a1 1 0 110-2h10.586l-2.293-2.293a1 1 0 010-1.414z" clip-rule="evenodd" />
            </svg>
        </span>
    @endif
</div>
