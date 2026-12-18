<x-app-layout>
    <x-slot name="header">User Management</x-slot>

    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-sm text-neutral-600">
                    Manage which people can access the app, what role they hold, and which menus they may edit beyond the default (read-only, except Job Descriptions).
                </p>
                <p class="mt-1 text-sm text-neutral-500">{{ $users->total() }} user(s) found.</p>
            </div>
            <x-button href="{{ route('admin.users.create') }}" class="shrink-0">Add User</x-button>
        </div>

        @php
            $activeFieldClass = 'border-brand-300 bg-brand-50 text-brand-800 font-medium ring-1 ring-brand-200 shadow-sm';
            $defaultFieldClass = 'border-neutral-300 hover:border-accent-400';
            $filterActiveCount = collect($filters)->filter(fn ($value) => filled($value))->count();
        @endphp

        <x-floating-filter :active-count="$filterActiveCount">
            <form method="GET" action="{{ route('admin.users.index') }}" class="grid grid-cols-1 gap-2.5 rounded-lg border border-neutral-200 bg-white p-3 shadow-sm sm:grid-cols-2 lg:grid-cols-4">
                <input type="hidden" name="filtered" value="1">
                <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search name or email..."
                       class="col-span-1 rounded-md text-sm py-1.5 transition focus:border-brand-500 focus:ring-brand-500 sm:col-span-2 {{ filled($filters['search'] ?? null) ? $activeFieldClass : $defaultFieldClass }}" />

                <x-multi-select-filter name="role" label="All Roles"
                    :options="collect($roles)->mapWithKeys(fn ($role) => [$role->value => $role->label()])" :selected="$filters['role'] ?? []" />

                <x-multi-select-filter name="department_id" label="All Departments"
                    :options="$departments->pluck('name', 'id')" :selected="$filters['department_id'] ?? []" />

                <x-multi-select-filter name="position_id" label="All Positions"
                    :options="$positions->pluck('title', 'id')" :selected="$filters['position_id'] ?? []" />

                <x-multi-select-filter name="password_state" label="All Password Statuses"
                    :options="['must_change' => 'Must change password', 'changed' => 'Password changed']" :selected="$filters['password_state'] ?? []" />

                <x-multi-select-filter name="employee_link" label="Linked & unlinked"
                    :options="['linked' => 'Linked to an employee', 'unlinked' => 'Not linked to an employee']" :selected="$filters['employee_link'] ?? []" />

                <div class="col-span-1 flex gap-2 sm:col-span-2 lg:col-span-4">
                    <x-button size="sm" type="submit">Filter</x-button>
                    <x-button variant="secondary" size="sm" href="{{ route('admin.users.index', ['reset' => 1]) }}">Reset</x-button>
                </div>
            </form>
        </x-floating-filter>

        <div class="max-h-[70vh] overflow-auto rounded-lg border border-neutral-200 bg-white shadow-md">
            <table class="min-w-full divide-y divide-neutral-200 text-sm">
                <thead class="border-b-2 border-brand-500 bg-brand-50">
                    <tr>
                        <th class="sticky top-0 z-10 bg-brand-50 px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-brand-700">Name</th>
                        <th class="sticky top-0 z-10 bg-brand-50 px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-brand-700">Email</th>
                        <th class="sticky top-0 z-10 bg-brand-50 px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-brand-700">Position</th>
                        <th class="sticky top-0 z-10 bg-brand-50 px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-brand-700">Role</th>
                        <th class="sticky top-0 z-10 bg-brand-50 px-3 py-2"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100">
                    @foreach ($users as $user)
                        <tr>
                            <td class="px-3 py-2 font-medium text-neutral-900">{{ $user->name }}</td>
                            <td class="px-3 py-2 text-neutral-600">{{ $user->email }}</td>
                            <td class="px-3 py-2 text-neutral-600">
                                {{ $user->employee?->position?->title ?? '—' }}
                                @if ($user->employee?->department)
                                    <span class="text-xs text-neutral-400">({{ $user->employee->department->name }})</span>
                                @endif
                            </td>
                            <td class="px-3 py-2">
                                @foreach ($user->roles as $role)
                                    <span class="inline-flex rounded-full bg-neutral-100 px-2 py-1 text-xs font-medium text-neutral-700">{{ $role->name }}</span>
                                @endforeach
                            </td>
                            <td class="px-3 py-2 text-right">
                                <div class="inline-flex items-center justify-end gap-1">
                                <a href="{{ route('admin.users.edit', $user) }}" class="inline-flex rounded p-1.5 text-neutral-600 hover:bg-neutral-100 hover:text-neutral-900" title="Manage" aria-label="Manage {{ $user->name }}">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zM19.5 7.125L16.875 4.5"/></svg>
                                </a>
                                @role(\App\Enums\RoleName::Administrator->value)
                                    @unless ($user->is(auth()->user()))
                                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="inline"
                                              onsubmit="return confirm('Delete {{ $user->name }}? This cannot be undone.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex rounded p-1.5 text-danger-600 hover:bg-danger-50 hover:text-danger-700" title="Delete" aria-label="Delete {{ $user->name }}">
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.94-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/></svg>
                                            </button>
                                        </form>
                                    @endunless
                                @endrole
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $users->links() }}
    </div>
</x-app-layout>
