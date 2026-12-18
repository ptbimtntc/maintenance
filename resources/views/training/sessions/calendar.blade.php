@php
$sessionStatusStyles = ['scheduled' => 'bg-accent-100 text-accent-800', 'ongoing' => 'bg-warning-100 text-warning-800', 'completed' => 'bg-success-100 text-success-800', 'cancelled' => 'bg-neutral-100 text-neutral-500'];
@endphp

<x-app-layout>
    <x-slot name="header">Training Calendar</x-slot>

    <div class="space-y-6">
        @php
            $activeFieldClass = 'border-brand-300 bg-brand-50 text-brand-800 font-medium ring-1 ring-brand-200 shadow-sm';
            $defaultFieldClass = 'border-neutral-300 hover:border-accent-400';
            $filterActiveCount = collect($filters)->except(['view', 'month'])->filter(fn ($value) => filled($value))->count();
        @endphp

        <div class="flex flex-wrap items-start justify-between gap-3">
            <x-floating-filter :active-count="$filterActiveCount">
                <form method="GET" class="flex flex-wrap gap-2.5 rounded-lg border border-neutral-200 bg-white p-3 shadow-sm">
                <input type="hidden" name="filtered" value="1">
                    <input type="hidden" name="view" value="{{ $view }}">
                    @if ($view === 'grid')
                        <input type="hidden" name="month" value="{{ $month->format('Y-m') }}">
                    @endif
                    <select name="status" class="rounded-md text-sm py-1.5 transition focus:border-brand-500 focus:ring-brand-500 {{ filled($filters['status'] ?? null) ? $activeFieldClass : $defaultFieldClass }}">
                        <option value="">All Statuses</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status }}" @selected(($filters['status'] ?? null) === $status)>{{ ucfirst($status) }}</option>
                        @endforeach
                    </select>
                    <x-multi-select-filter name="training_program_id" label="All Programs" :options="$programOptions" :selected="$filters['training_program_id'] ?? []" />
                    <x-multi-select-filter name="training_category_id" label="All Training Categories" :options="$categoryOptions" :selected="$filters['training_category_id'] ?? []" />
                    <x-multi-select-filter name="location_id" label="All Locations" :options="$locationOptions" :selected="$filters['location_id'] ?? []" />
                    <input type="text" name="trainer" value="{{ $filters['trainer'] ?? '' }}" placeholder="Trainer name..."
                           class="rounded-md text-sm py-1.5 transition focus:border-brand-500 focus:ring-brand-500 {{ filled($filters['trainer'] ?? null) ? $activeFieldClass : $defaultFieldClass }}" />
                    <x-button size="sm" type="submit">Filter</x-button>
                    <x-button variant="secondary" size="sm" href="{{ route('training.calendar', ['reset' => 1] + ['view' => $view]) }}">Reset</x-button>
                </form>
            </x-floating-filter>

            <div class="flex overflow-hidden rounded-md border border-neutral-300">
                <a href="{{ route('training.calendar', array_merge($filters, ['view' => 'list'])) }}"
                   class="px-4 py-2 text-sm font-medium {{ $view === 'list' ? 'bg-brand-600 text-white' : 'bg-white text-neutral-700 shadow-sm transition hover:bg-neutral-50' }}">List</a>
                <a href="{{ route('training.calendar', array_merge($filters, ['view' => 'grid'])) }}"
                   class="px-4 py-2 text-sm font-medium {{ $view === 'grid' ? 'bg-brand-600 text-white' : 'bg-white text-neutral-700 shadow-sm transition hover:bg-neutral-50' }}">Grid</a>
            </div>
        </div>

        @if ($view === 'grid')
            <div class="rounded-lg border border-neutral-200 bg-white p-4 shadow-md">
                <div class="mb-4 flex items-center justify-between">
                    <x-button variant="secondary" size="sm" href="{{ route('training.calendar', array_merge($filters, ['view' => 'grid', 'month' => $month->copy()->subMonth()->format('Y-m')])) }}">&larr; Prev</x-button>
                    <h2 class="text-lg font-semibold text-neutral-900">{{ $month->format('F Y') }}</h2>
                    <x-button variant="secondary" size="sm" href="{{ route('training.calendar', array_merge($filters, ['view' => 'grid', 'month' => $month->copy()->addMonth()->format('Y-m')])) }}">Next &rarr;</x-button>
                </div>

                <div class="grid grid-cols-7 gap-px overflow-hidden rounded-md border border-neutral-200 bg-neutral-200 text-xs">
                    @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $label)
                        <div class="bg-neutral-50 px-2 py-1.5 text-center font-medium uppercase tracking-wide text-neutral-500">{{ $label }}</div>
                    @endforeach

                    @foreach ($weeks as $week)
                        @foreach ($week as $day)
                            <div class="min-h-[6rem] bg-white p-1.5 align-top {{ $day['inMonth'] ? '' : 'bg-neutral-50 text-neutral-400' }}">
                                <div class="text-right text-xs {{ $day['date']->isToday() ? 'font-bold text-neutral-900' : 'text-neutral-500' }}">
                                    {{ $day['date']->day }}
                                </div>
                                <div class="mt-1 space-y-1">
                                    @foreach ($day['sessions'] as $session)
                                        <a href="{{ route('training.sessions.show', $session) }}"
                                           class="block truncate rounded px-1.5 py-0.5 {{ $sessionStatusStyles[$session->status] }}"
                                           title="{{ $session->trainingProgram->title }}">
                                            {{ $session->trainingProgram->title }}
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    @endforeach
                </div>
            </div>
        @else
        @forelse ($sessionsByMonth as $month => $sessions)
            <div>
                <h2 class="text-sm font-semibold uppercase tracking-wide text-neutral-500">{{ $month }}</h2>
                <div class="mt-3 overflow-x-auto rounded-lg border border-neutral-200 bg-white shadow-md shadow-md">
                    <table class="min-w-full divide-y divide-neutral-200 text-sm">
                        <thead class="border-b-2 border-brand-500 bg-brand-50">
                            <tr>
                                <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-brand-700">Dates</th>
                                <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-brand-700">Program</th>
                                <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-brand-700">Location</th>
                                <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-brand-700">Status</th>
                                <th class="px-3 py-2"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100">
                            @foreach ($sessions as $session)
                                <tr>
                                    <td class="px-3 py-2 text-neutral-800">{{ $session->start_date->format('d M') }} &ndash; {{ $session->end_date->format('d M Y') }}</td>
                                    <td class="px-3 py-2 font-medium text-neutral-900">{{ $session->trainingProgram->title }}</td>
                                    <td class="px-3 py-2 text-neutral-600">{{ $session->location?->name ?? '—' }}</td>
                                    <td class="px-3 py-2"><span class="inline-flex rounded-full px-2 py-1 text-xs font-medium {{ $sessionStatusStyles[$session->status] }}">{{ ucfirst($session->status) }}</span></td>
                                    <td class="px-3 py-2 text-right"><a href="{{ route('training.sessions.show', $session) }}" class="text-neutral-600 hover:underline">Manage</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @empty
            <div class="rounded-lg border border-dashed border-neutral-300 bg-white p-10 text-center text-sm text-neutral-500">
                No training sessions scheduled yet.
            </div>
        @endforelse
        @endif
    </div>
</x-app-layout>
