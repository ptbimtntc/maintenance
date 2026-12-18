<x-app-layout>
    <x-slot name="header">Organization Chart</x-slot>

    @php
        $activeFieldClass = 'border-brand-300 bg-brand-50 text-brand-800 font-medium ring-1 ring-brand-200 shadow-sm';
        $defaultFieldClass = 'border-neutral-300 hover:border-accent-400';
        $filterActiveCount = collect($filters)->filter(fn ($value) => filled($value))->count();
    @endphp

    @php
        // Links keep the current filters (applied=1 so the defaults aren't re-applied).
        $baseQuery = array_merge($filters, ['applied' => 1]);
        $viewUrl = fn (string $target) => route('organization-chart.index', $baseQuery + ['view' => in_array($target, ['chart', 'wall'], true) ? $target : 'gallery']);
    @endphp

    <div class="space-y-4">
        <div class="page-toolbar flex flex-wrap items-center gap-3">
            {{-- Gallery (default) / Chart switch; keeps the current filters. --}}
            <div class="inline-flex rounded-lg border border-neutral-200 bg-white p-0.5 shadow-sm" role="group" aria-label="Choose view">
                @foreach (['gallery' => ['Gallery', 'M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z'], 'chart' => ['Chart', 'M7.5 3.75H6A2.25 2.25 0 003.75 6v1.5M16.5 3.75H18A2.25 2.25 0 0120.25 6v1.5m0 9V18A2.25 2.25 0 0118 20.25h-1.5m-9 0H6A2.25 2.25 0 013.75 18v-1.5M12 7.5v3m0 0h-3.75v3M12 10.5h3.75v3M9.75 7.5h4.5v-3h-4.5v3zM6.75 16.5h3v-3h-3v3zm7.5 0h3v-3h-3v3z'], 'wall' => ['Wall', 'M6 20.25h12m-7.5-3v3m3-3v3m-10.125-3h17.25c.621 0 1.125-.504 1.125-1.125V4.875c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125z']] as $key => [$label, $icon])
                    <a href="{{ $viewUrl($key) }}"
                       @if ($view === $key) aria-current="page" @endif
                       @class([
                           'inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-sm font-medium transition',
                           'bg-neutral-900 text-white shadow-sm' => $view === $key,
                           'text-neutral-600 hover:bg-neutral-100 hover:text-neutral-900' => $view !== $key,
                       ])>
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}" /></svg>
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </div>

        <x-floating-filter :active-count="$filterActiveCount">
            <form method="GET" action="{{ route('organization-chart.index') }}" class="grid grid-cols-1 gap-2.5 rounded-lg border border-neutral-200 bg-white p-3 shadow-sm sm:grid-cols-2 lg:grid-cols-6">
                <input type="hidden" name="filtered" value="1">
                <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search name or NIK..."
                       class="rounded-md text-sm py-1.5 transition focus:border-brand-500 focus:ring-brand-500 sm:col-span-2 {{ filled($filters['search'] ?? null) ? $activeFieldClass : $defaultFieldClass }}" />

                <input type="hidden" name="applied" value="1" />
                @if ($view !== 'gallery')
                    <input type="hidden" name="view" value="{{ $view }}" />
                @endif

                <x-multi-select-filter name="business_unit_id" label="All Business Units"
                                       :options="$businessUnits->pluck('name', 'id')" :selected="$filters['business_unit_id']" />

                <x-multi-select-filter name="department_id" label="All Departments"
                                       :options="$departments->pluck('name', 'id')" :selected="$filters['department_id']" />

                <x-multi-select-filter name="employment_type_id" label="All Employment Types"
                                       :options="$employmentTypes->pluck('name', 'id')" :selected="$filters['employment_type_id']" />

                <x-multi-select-filter name="maintenance_area_id" label="All Maintenance Areas"
                                       :options="$maintenanceAreas->pluck('name', 'id')" :selected="$filters['maintenance_area_id']" />

                <x-multi-select-filter name="maintenance_team_id" label="All Maintenance Teams"
                                       :options="$maintenanceTeams->pluck('name', 'id')" :selected="$filters['maintenance_team_id']" />

                <x-multi-select-filter name="position_id" label="All Positions"
                                       :options="$positions->pluck('title', 'id')" :selected="$filters['position_id']" />

                <x-multi-select-filter name="shift_id" label="All Shifts"
                                       :options="$shifts->pluck('name', 'id')" :selected="$filters['shift_id']" />

                <div class="flex gap-2">
                    <x-button size="sm" type="submit">Filter</x-button>
                    <x-button variant="secondary" size="sm" href="{{ route('organization-chart.index', ['reset' => 1] + ($view !== 'gallery' ? ['view' => $view] : [])) }}">Reset</x-button>
                </div>
            </form>
        </x-floating-filter>

        @if ($view === 'gallery')
            @include('organization-chart._gallery')
        @elseif ($view === 'wall')
            @include('organization-chart._wall')
        @else
        <div class="flex flex-wrap items-center gap-x-4 gap-y-2 rounded-lg border border-neutral-200 bg-white p-4 text-sm shadow-md">
            <span class="font-medium text-neutral-700">Legend:</span>
            <span class="inline-flex items-center gap-2">
                <span class="h-4 w-4 rounded border border-accent-700 bg-accent-600"></span>
                Blue Collar (BC)
                <span class="rounded-full bg-neutral-100 px-2 py-0.5 text-xs font-semibold text-neutral-700">{{ $workforceCounts->get('BC', 0) }}</span>
            </span>
            <span class="inline-flex items-center gap-2">
                <span class="h-4 w-4 rounded border border-neutral-400 bg-white"></span>
                White Collar Management (WCM)
                <span class="rounded-full bg-neutral-100 px-2 py-0.5 text-xs font-semibold text-neutral-700">{{ $workforceCounts->get('WCM', 0) }}</span>
            </span>
            <span class="inline-flex items-center gap-2">
                <span class="h-4 w-4 rounded border border-pink-700 bg-pink-500"></span>
                Internship (Non BC/WCM)
                <span class="rounded-full bg-neutral-100 px-2 py-0.5 text-xs font-semibold text-neutral-700">{{ $workforceCounts->get('INTERN', 0) }}</span>
            </span>
            <span class="inline-flex items-center gap-2 text-neutral-600">
                <span class="font-semibold">M</span> Mechanic
                <span class="font-semibold">E</span> Electric
            </span>
            @if ($filtered)
                <span class="inline-flex items-center gap-2 rounded-full bg-brand-50 px-2.5 py-1 text-xs font-medium text-brand-700">
                    <span class="h-2 w-2 rounded-full bg-brand-500"></span>
                    Showing {{ $matchCount }} {{ Str::plural('match', $matchCount) }} and their reporting line to the top
                </span>
            @endif
            <span class="ml-auto inline-flex gap-2">
                <x-button variant="secondary" size="xs" type="button" @click="$dispatch('org-expand-all')">Expand all</x-button>
                <x-button variant="secondary" size="xs" type="button" @click="$dispatch('org-collapse-all')">Collapse all</x-button>
            </span>
        </div>

        @if ($roots->isEmpty())
            <div class="rounded-lg border border-dashed border-neutral-300 bg-white p-10 text-center text-sm text-neutral-500">
                @if ($filtered)
                    No employees match your search or filters.
                @else
                    No employees to show yet.
                @endif
            </div>
        @else
            {{-- Opens fitted to the screen (resources/js/org-chart.js). --}}
            @php
                // Printed on exported files, so a filtered chart is never mistaken for the whole organization.
                $namesOf = fn ($options, $ids) => $options->whereIn('id', (array) $ids)->pluck('name')->implode(', ');
                $exportFilters = collect([
                    'Business Unit' => $namesOf($businessUnits, $filters['business_unit_id'] ?? []),
                    'Department' => $namesOf($departments, $filters['department_id'] ?? []),
                    'Employment Type' => $namesOf($employmentTypes, $filters['employment_type_id'] ?? []),
                    'Maintenance Area' => $namesOf($maintenanceAreas, $filters['maintenance_area_id'] ?? []),
                    'Maintenance Team' => $namesOf($maintenanceTeams, $filters['maintenance_team_id'] ?? []),
                    'Position' => $positions->whereIn('id', (array) ($filters['position_id'] ?? []))->pluck('title')->implode(', '),
                    'Shift' => $namesOf($shifts, $filters['shift_id'] ?? []),
                    'Pencarian' => $filters['search'] ?? '',
                ])->filter()->map(fn ($value, $label) => $label.': '.$value)->implode(' · ');
            @endphp
            <div class="org-viewer" data-org-viewer data-export-title="Organization Chart — PT Bekaert Indonesia"
                 data-export-subtitle="{{ $exportFilters !== '' ? 'Filter '.$exportFilters : 'Tanpa filter' }}">
                <div class="org-viewer__controls" role="group" aria-label="Chart zoom">
                    <button type="button" data-org-action="out" aria-label="Zoom out" title="Zoom out">&minus;</button>
                    <span data-org-level aria-live="polite">100%</span>
                    <button type="button" data-org-action="in" aria-label="Zoom in" title="Zoom in">+</button>
                    <button type="button" data-org-action="reset" title="Back to 100%">Reset</button>
                    <button type="button" data-org-action="fit" title="Fit the whole chart in the window">Fit to screen</button>
                    <div class="org-export" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
                        <button type="button" class="org-export__toggle" @click="open = ! open" :aria-expanded="open.toString()" aria-haspopup="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3.5v11m0 0 4-4m-4 4-4-4M4 16.5v2A2 2 0 0 0 6 20.5h12a2 2 0 0 0 2-2v-2"/></svg>
                            Export
                        </button>
                        <div class="org-export__menu glass-popover" x-show="open" x-cloak x-transition.opacity.duration.150ms>
                            @foreach (['png' => ['PNG', 'Gambar kualitas tinggi'], 'jpg' => ['JPG', 'Gambar ukuran lebih ringan'], 'pdf' => ['PDF', 'Satu halaman seukuran bagan'], 'svg' => ['SVG', 'Vektor, tajam saat diperbesar'], 'docx' => ['Word (.docx)', 'Bagan dan daftar hierarki']] as $format => [$label, $hint])
                                <button type="button" data-org-export="{{ $format }}" @click="open = false">
                                    <strong>{{ $label }}</strong><span>{{ $hint }}</span>
                                </button>
                            @endforeach
                            <p>Berisi semua orang pada bagan sesuai filter aktif, termasuk tim yang sedang ditutup. File memuat foto dan data karyawan.</p>
                        </div>
                    </div>
                </div>
                <p class="org-viewer__status" data-org-status role="status" hidden></p>

                <div class="org-chart-canvas" data-org-canvas tabindex="0" aria-label="Organization chart, drag or scroll to move around">
                    <div class="org-chart-stage">
                        <ul class="org-chart-tree">
                            @foreach ($roots as $root)
                                @include('organization-chart._node', ['employee' => $root, 'childrenByParent' => $childrenByParent, 'highlightIds' => $highlightIds, 'forceExpand' => $searching, 'teamTrades' => $teamTrades])
                            @endforeach
                        </ul>
                    </div>
                </div>

                <p class="org-viewer__note" data-org-note hidden>Chart is larger than the screen at a readable size: drag to move, or zoom out.</p>
            </div>
        @endif
        @endif
    </div>
</x-app-layout>
