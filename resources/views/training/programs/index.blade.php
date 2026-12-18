@php
$statusStyles = ['draft' => 'bg-neutral-100 text-neutral-700', 'active' => 'bg-success-100 text-success-800', 'inactive' => 'bg-neutral-100 text-neutral-500'];
@endphp

<x-app-layout>
    <x-slot name="header">Training Programs</x-slot>

    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2">
                <p class="text-sm text-neutral-500">{{ $programs->total() }} program(s).</p>
                <x-read-only-badge menu="training" />
            </div>
            @can(\App\Enums\PermissionName::ManageTraining->value)
                <x-button href="{{ route('training.programs.create') }}">Add Program</x-button>
            @endcan
        </div>

        @php
            $activeFieldClass = 'border-brand-300 bg-brand-50 text-brand-800 font-medium ring-1 ring-brand-200 shadow-sm';
            $defaultFieldClass = 'border-neutral-300 hover:border-accent-400';
            $filterActiveCount = collect($filters)->filter(fn ($value) => filled($value))->count();
        @endphp

        <x-floating-filter :active-count="$filterActiveCount">
            <form method="GET" class="grid grid-cols-1 gap-2.5 rounded-lg border border-neutral-200 bg-white p-3 shadow-sm sm:grid-cols-4">
                <input type="hidden" name="filtered" value="1">
                <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search program title or code..."
                       class="rounded-md text-sm py-1.5 transition focus:border-brand-500 focus:ring-brand-500 {{ filled($filters['search'] ?? null) ? 'border-brand-300 bg-brand-50 text-brand-800 font-medium ring-1 ring-brand-200' : 'border-neutral-300 hover:border-accent-400' }}" />
                <x-multi-select-filter name="training_category_id" label="All Categories"
                    :options="$categories->pluck('name', 'id')" :selected="$filters['training_category_id'] ?? []" />
                <x-multi-select-filter name="status" label="All Statuses"
                    :options="collect($statuses)->mapWithKeys(fn ($s) => [$s => ucfirst($s)])" :selected="$filters['status'] ?? []" />
                <x-multi-select-filter name="training_type_id" label="All Training Types" :options="$types" :selected="$filters['training_type_id'] ?? []" />
                <x-multi-select-filter name="delivery" label="Internal & External"
                    :options="['internal' => 'Internal', 'external' => 'External']" :selected="$filters['delivery'] ?? []" />
                <x-multi-select-filter name="training_provider_id" label="All Providers" :options="$providers" :selected="$filters['training_provider_id'] ?? []" />
                <div class="flex gap-2">
                    <x-button size="sm" type="submit">Filter</x-button>
                    <x-button variant="secondary" size="sm" href="{{ route('training.programs.index', ['reset' => 1]) }}">Reset</x-button>
                </div>
            </form>
        </x-floating-filter>

        <div class="max-h-[70vh] overflow-auto rounded-lg border border-neutral-200 bg-white shadow-md">
            <table class="min-w-full divide-y divide-neutral-200 text-sm">
                <thead class="border-b-2 border-brand-500 bg-brand-50">
                    <tr>
                        <th class="sticky top-0 z-10 bg-brand-50 px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-brand-700">Title</th>
                        <th class="sticky top-0 z-10 bg-brand-50 px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-brand-700">Category</th>
                        <th class="sticky top-0 z-10 bg-brand-50 px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-brand-700">Type</th>
                        <th class="sticky top-0 z-10 bg-brand-50 px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-brand-700">Sessions</th>
                        <th class="sticky top-0 z-10 bg-brand-50 px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-brand-700">Status</th>
                        <th class="sticky top-0 z-10 bg-brand-50 px-3 py-2"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100">
                    @forelse ($programs as $program)
                        <tr>
                            <td class="px-3 py-2 font-medium text-neutral-900">{{ $program->title }}</td>
                            <td class="px-3 py-2 text-neutral-600">{{ $program->trainingCategory?->name ?? '—' }}</td>
                            <td class="px-3 py-2 text-neutral-600">{{ $program->trainingType?->name ?? '—' }}</td>
                            <td class="px-3 py-2 text-neutral-600">{{ $program->sessions_count }}</td>
                            <td class="px-3 py-2"><span class="inline-flex rounded-full px-2 py-1 text-xs font-medium {{ $statusStyles[$program->status] }}">{{ ucfirst($program->status) }}</span></td>
                            <td class="px-3 py-2 text-right whitespace-nowrap"><a href="{{ route('training.programs.questions.index', $program) }}" class="font-medium text-accent-600 hover:underline">Quiz</a> <a href="{{ route('training.programs.show', $program) }}" class="ml-3 text-neutral-600 hover:underline">View</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-10 text-center text-neutral-500">No training programs yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $programs->links() }}
    </div>
</x-app-layout>
