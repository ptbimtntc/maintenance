<x-app-layout>
    <x-slot name="header">Project</x-slot>

    <div class="space-y-6" x-data="{ creating: {{ $errors->any() ? 'true' : 'false' }} }">
        @if (session('status'))
            <div class="rounded-md bg-success-50 px-4 py-3 text-sm text-success-800">{{ session('status') }}</div>
        @endif

        <div class="flex items-center justify-between">
            <p class="text-sm text-neutral-500">Plan work as a task sheet with a Gantt chart, like Microsoft Project.</p>
            <div class="flex items-center gap-2">
                @include('projects._guide')
                <x-primary-button type="button" @click="creating = true">+ New Project</x-primary-button>
            </div>
        </div>

        @foreach (['My projects' => $mine, 'Shared with me' => $shared] as $title => $list)
            <section class="space-y-2">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-neutral-500">{{ $title }} ({{ $list->count() }})</h2>
                @if ($list->isEmpty())
                    <p class="rounded-lg border border-neutral-200 bg-white p-6 text-sm text-neutral-500 shadow-sm">No projects yet.</p>
                @else
                    <div class="overflow-x-auto rounded-lg border border-neutral-200 bg-white shadow-sm">
                        <table class="min-w-full divide-y divide-neutral-200 text-sm">
                            <thead class="bg-neutral-50 text-left text-xs font-semibold uppercase text-neutral-500">
                                <tr>
                                    <th class="px-4 py-2">Project</th>
                                    <th class="px-4 py-2">Owner</th>
                                    <th class="px-4 py-2">Visible to</th>
                                    <th class="px-4 py-2">Start</th>
                                    <th class="px-4 py-2">Finish</th>
                                    <th class="px-4 py-2">Tasks</th>
                                    <th class="px-4 py-2 w-40">Avg. progress</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100">
                                @foreach ($list as $p)
                                    @php $avg = (int) round($p->tasks_avg_progress ?? 0); @endphp
                                    <tr class="hover:bg-brand-50/40">
                                        <td class="px-4 py-2"><a href="{{ route('projects.show', $p) }}" class="font-medium text-brand-700 hover:underline">{{ $p->name }}</a></td>
                                        <td class="px-4 py-2 text-neutral-600">{{ $p->owner->name }}</td>
                                        <td class="px-4 py-2 text-neutral-600">{{ $p->visibilityLabel() }}</td>
                                        <td class="px-4 py-2 text-neutral-600">{{ $p->tasks_min_start_date ? \Carbon\Carbon::parse($p->tasks_min_start_date)->format('d M Y') : '—' }}</td>
                                        <td class="px-4 py-2 text-neutral-600">{{ $p->tasks_max_end_date ? \Carbon\Carbon::parse($p->tasks_max_end_date)->format('d M Y') : '—' }}</td>
                                        <td class="px-4 py-2 text-neutral-600">{{ $p->tasks_count }}</td>
                                        <td class="px-4 py-2">
                                            <div class="flex items-center gap-2"><div class="h-1.5 flex-1 rounded bg-neutral-200"><div class="h-1.5 rounded bg-brand-500" style="width: {{ $avg }}%"></div></div><span class="text-xs text-neutral-500">{{ $avg }}%</span></div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        @endforeach

        <div x-show="creating" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" @keydown.escape.window="creating = false">
            <form method="POST" action="{{ route('projects.store') }}" @click.outside="creating = false" class="w-full max-w-lg space-y-4 rounded-lg bg-white p-6 shadow-xl">
                @csrf
                <h3 class="text-lg font-semibold">New Project</h3>
                @if ($errors->any())
                    <div class="rounded-md bg-danger-50 px-3 py-2 text-sm text-danger-800">{{ $errors->first() }}</div>
                @endif
                <div>
                    <x-input-label for="name" value="Project name" />
                    <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name')" required maxlength="150" />
                </div>
                <div>
                    <x-input-label for="description" value="Description (optional)" />
                    <textarea id="description" name="description" rows="2" class="mt-1 block w-full rounded-md border-neutral-300 text-sm shadow-sm">{{ old('description') }}</textarea>
                </div>
                @include('projects._visibility', ['project' => null])
                <div class="flex justify-end gap-2">
                    <x-secondary-button type="button" @click="creating = false">Cancel</x-secondary-button>
                    <x-primary-button>Create</x-primary-button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
