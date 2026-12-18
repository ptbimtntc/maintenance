@php
$completionStyles = ['completed' => 'bg-success-100 text-success-800', 'incomplete' => 'bg-warning-100 text-warning-800', 'failed' => 'bg-danger-100 text-danger-800'];
@endphp

<x-app-layout>
    <x-slot name="header">Training Records</x-slot>

    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <p class="text-sm text-neutral-500">{{ $records->total() }} training record(s) found.</p>
                <x-read-only-badge menu="training" />
            </div>

            @can(\App\Enums\PermissionName::ManageTrainingRecords->value)
                <div class="flex items-center gap-2">
                    <x-button variant="secondary" href="{{ route('training.records.index', array_merge(request()->query(), ['export' => 'xlsx'])) }}">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5" />
                        </svg>
                        Export XLSX
                    </x-button>

                    <form method="POST" action="{{ route('training.records.import') }}" enctype="multipart/form-data">
                        @csrf
                        <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-md border border-neutral-300 bg-white px-3.5 py-2 text-sm font-medium text-neutral-700 shadow-sm transition hover:bg-neutral-50">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-4.5L12 16.5m0 0 4.5-4.5M12 16.5V3" />
                            </svg>
                            Import XLSX
                            <input type="file" name="file" accept=".xlsx" class="hidden" onchange="this.form.requestSubmit()">
                        </label>
                    </form>
                </div>
            @endcan
        </div>

        @if (session('import_errors'))
            <div class="rounded-md border border-warning-200 bg-warning-50 px-4 py-3 text-sm text-warning-800">
                {{ session('import_errors') }}
            </div>
        @endif

        @php
            $activeFieldClass = 'border-brand-300 bg-brand-50 text-brand-800 font-medium ring-1 ring-brand-200 shadow-sm';
            $defaultFieldClass = 'border-neutral-300 hover:border-accent-400';
            $filterActiveCount = collect($filters)->filter(fn ($value) => filled($value))->count();
        @endphp

        <x-floating-filter :active-count="$filterActiveCount">
            <form method="GET" class="grid grid-cols-1 gap-2.5 rounded-lg border border-neutral-200 bg-white p-3 shadow-sm sm:grid-cols-3">
                <input type="hidden" name="filtered" value="1">
                <input type="text" name="employee_search" value="{{ $filters['employee_search'] ?? '' }}" placeholder="Search employee..." class="rounded-md text-sm py-1.5 transition focus:border-brand-500 focus:ring-brand-500 {{ filled($filters['employee_search'] ?? null) ? $activeFieldClass : $defaultFieldClass }}" />
                <x-multi-select-filter name="completion_status" label="All Completion Statuses"
                    :options="collect($completionStatuses)->mapWithKeys(fn ($s) => [$s => ucfirst($s)])" :selected="$filters['completion_status'] ?? []" />
                <x-multi-select-filter name="training_program_id" label="All Programs" :options="$programs" :selected="$filters['training_program_id'] ?? []" />
                <x-multi-select-filter name="training_category_id" label="All Training Categories" :options="$categories" :selected="$filters['training_category_id'] ?? []" />
                <x-multi-select-filter name="maintenance_team_id" label="All Maintenance Teams" :options="$teams" :selected="$filters['maintenance_team_id'] ?? []" />
                <x-date-range-filter label="Training date" :from="$filters['date_from'] ?? null" :until="$filters['date_until'] ?? null" />
                <div class="flex gap-2">
                    <x-button size="sm" type="submit">Filter</x-button>
                    <x-button variant="secondary" size="sm" href="{{ route('training.records.index', ['reset' => 1]) }}">Reset</x-button>
                </div>
            </form>
        </x-floating-filter>

        <div class="max-h-[70vh] overflow-auto rounded-lg border border-neutral-200 bg-white shadow-md">
            <table class="min-w-full divide-y divide-neutral-200 text-sm">
                <thead class="border-b-2 border-brand-500 bg-brand-50">
                    <tr>
                        <th class="sticky top-0 z-10 bg-brand-50 px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-brand-700">Employee</th>
                        <th class="sticky top-0 z-10 bg-brand-50 px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-brand-700">Program</th>
                        <th class="sticky top-0 z-10 bg-brand-50 px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-brand-700">Date</th>
                        <th class="sticky top-0 z-10 bg-brand-50 px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-brand-700">Duration (hrs)</th>
                        <th class="sticky top-0 z-10 bg-brand-50 px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-brand-700">Completion</th>
                        <th class="sticky top-0 z-10 bg-brand-50 px-3 py-2"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100">
                    @forelse ($records as $record)
                        <tr>
                            <td class="px-3 py-2 font-medium text-neutral-900">{{ $record->employee->full_name }}</td>
                            <td class="px-3 py-2 text-neutral-600">{{ $record->trainingProgram?->title ?? '—' }}</td>
                            <td class="px-3 py-2 text-neutral-600">{{ $record->training_date->format('d M Y') }}</td>
                            <td class="px-3 py-2 text-neutral-600">{{ $record->duration_hours ?? '—' }}</td>
                            <td class="px-3 py-2"><span class="inline-flex rounded-full px-2 py-1 text-xs font-medium {{ $completionStyles[$record->completion_status] }}">{{ ucfirst($record->completion_status) }}</span></td>
                            <td class="px-3 py-2 text-right"><a href="{{ route('employees.show', ['employee' => $record->employee, 'from' => 'training-records']) }}" class="text-neutral-600 hover:underline">View Employee</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-10 text-center text-neutral-500">No training records yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $records->links() }}
    </div>
</x-app-layout>
