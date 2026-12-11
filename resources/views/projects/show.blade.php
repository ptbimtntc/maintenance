<x-app-layout>
    <x-slot name="header">Project &middot; {{ $project->name }}</x-slot>

    <div class="space-y-3" x-data="projectGantt(@js($rows), @js(['canEdit' => $canEdit]))" x-init="init()">
        @if (session('status'))
            <div class="rounded-md bg-success-50 px-4 py-2 text-sm text-success-800">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="rounded-md bg-danger-50 px-4 py-2 text-sm text-danger-800">{{ $errors->first() }}</div>
        @endif

        {{-- Ribbon --}}
        <div class="flex flex-wrap items-center gap-2 rounded-lg border border-neutral-200 bg-white px-3 py-2 shadow-sm">
            <a href="{{ route('projects.index') }}" class="text-sm text-neutral-500 hover:text-brand-700">&larr; Projects</a>
            <span class="mx-1 h-5 w-px bg-neutral-200"></span>
            @if ($canEdit)
                <button type="button" @click="openNew(null)" class="rounded-md bg-brand-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-brand-700">+ Task</button>
                <button type="button" @click="openNew(null, true)" class="rounded-md border border-neutral-300 px-3 py-1.5 text-xs font-semibold text-neutral-700 hover:bg-neutral-50">&#9670; Milestone</button>
                <template x-if="selected">
                    <span class="flex items-center gap-1">
                        <button type="button" @click="openNew(selected.id)" title="Add subtask under selected task" class="rounded-md border border-neutral-300 px-2 py-1.5 text-xs hover:bg-neutral-50">+ Subtask</button>
                        <button type="button" @click="move('outdent')" title="Outdent" class="rounded-md border border-neutral-300 px-2 py-1.5 text-xs hover:bg-neutral-50">&#8676;</button>
                        <button type="button" @click="move('indent')" title="Indent (make subtask of the task above)" class="rounded-md border border-neutral-300 px-2 py-1.5 text-xs hover:bg-neutral-50">&#8677;</button>
                        <button type="button" @click="move('up')" title="Move up" class="rounded-md border border-neutral-300 px-2 py-1.5 text-xs hover:bg-neutral-50">&#8593;</button>
                        <button type="button" @click="move('down')" title="Move down" class="rounded-md border border-neutral-300 px-2 py-1.5 text-xs hover:bg-neutral-50">&#8595;</button>
                        <button type="button" @click="openEdit(selected)" class="rounded-md border border-neutral-300 px-2 py-1.5 text-xs hover:bg-neutral-50">Edit</button>
                    </span>
                </template>
                <span class="mx-1 h-5 w-px bg-neutral-200"></span>
            @endif
            <span class="text-xs text-neutral-500">Timescale</span>
            <div class="inline-flex overflow-hidden rounded-md border border-neutral-300 text-xs">
                <template x-for="s in ['day', 'week', 'month']" :key="s">
                    <button type="button" @click="setScale(s)" :class="scale === s ? 'bg-brand-600 text-white' : 'bg-white text-neutral-700 hover:bg-neutral-50'" class="px-2.5 py-1.5 capitalize" x-text="s"></button>
                </template>
            </div>
            <button type="button" @click="scrollToToday()" class="rounded-md border border-neutral-300 px-2.5 py-1.5 text-xs hover:bg-neutral-50">Today</button>
            <div class="ml-auto flex items-center gap-3 text-xs text-neutral-500">
                @include('projects._guide')
                <span>Owner: <span class="font-medium text-neutral-700">{{ $project->owner->name }}</span></span>
                <span>Visible to: <span class="font-medium text-neutral-700">{{ $project->visibilityLabel() }}</span></span>
                @if ($canManage)
                    <button type="button" @click="settings = true" class="rounded-md border border-neutral-300 px-2.5 py-1.5 text-neutral-700 hover:bg-neutral-50">Settings</button>
                @endif
            </div>
        </div>

        @if ($project->description)
            <p class="text-sm text-neutral-600">{{ $project->description }}</p>
        @endif

        {{-- Sheet + Gantt share one vertical scroll; each side scrolls horizontally on its own. --}}
        <div class="overflow-y-auto rounded-lg border border-neutral-300 bg-white shadow-sm" style="max-height: calc(100vh - 230px)">
            <div class="flex min-w-0">
                {{-- Task sheet --}}
                <div class="shrink-0 overflow-x-auto border-r-2 border-neutral-300" style="width: min(52%, 760px); resize: horizontal;">
                    <table class="w-full table-fixed border-collapse text-xs" style="min-width: 700px">
                        <colgroup>
                            <col style="width: 44px"><col><col style="width: 64px"><col style="width: 90px"><col style="width: 90px"><col style="width: 52px"><col style="width: 58px"><col style="width: 120px">
                        </colgroup>
                        <thead class="sticky top-0 z-20 bg-neutral-100 text-left text-[11px] font-semibold text-neutral-600">
                            <tr :style="`height: ${headerH}px`">
                                <th class="border-b border-r border-neutral-300 px-1 text-center">#</th>
                                <th class="border-b border-r border-neutral-300 px-2">Task Name</th>
                                <th class="border-b border-r border-neutral-300 px-2">Duration</th>
                                <th class="border-b border-r border-neutral-300 px-2">Start</th>
                                <th class="border-b border-r border-neutral-300 px-2">Finish</th>
                                <th class="border-b border-r border-neutral-300 px-2">% Done</th>
                                <th class="border-b border-r border-neutral-300 px-2">Pred.</th>
                                <th class="border-b border-neutral-300 px-2">Resource</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="row in visibleRows" :key="row.id">
                                <tr :style="`height: ${rowH}px`" @click="selectedId = row.id" @dblclick="canEdit && openEdit(row)"
                                    :class="selectedId === row.id ? 'bg-brand-100' : 'hover:bg-neutral-50'" class="cursor-default">
                                    <td class="border-b border-r border-neutral-200 px-1 text-center text-neutral-400" x-text="row.wbs"></td>
                                    <td class="truncate border-b border-r border-neutral-200 px-1" :class="row.summary && 'font-semibold'">
                                        <span :style="`padding-left: ${row.depth * 16}px`" class="inline-flex max-w-full items-center gap-1">
                                            <button type="button" x-show="row.summary" @click.stop="toggle(row.id)" class="w-3 text-neutral-500" x-text="collapsed[row.id] ? '▸' : '▾'"></button>
                                            <span x-show="!row.summary" class="w-3"></span>
                                            <span x-show="row.milestone" class="text-neutral-700">&#9670;</span>
                                            <span class="truncate" x-text="row.name" :title="row.notes || row.name"></span>
                                        </span>
                                    </td>
                                    <td class="border-b border-r border-neutral-200 px-2" x-text="row.duration + (row.duration === 1 ? ' day' : ' days')"></td>
                                    <td class="border-b border-r border-neutral-200 px-2" x-text="fmt(row.start)"></td>
                                    <td class="border-b border-r border-neutral-200 px-2" x-text="fmt(row.end)"></td>
                                    <td class="border-b border-r border-neutral-200 px-2 text-right" x-text="row.progress + '%'"></td>
                                    <td class="border-b border-r border-neutral-200 px-2" x-text="row.predecessor || ''"></td>
                                    <td class="truncate border-b border-neutral-200 px-2" x-text="row.assignee || ''"></td>
                                </tr>
                            </template>
                            <tr x-show="rows.length === 0">
                                <td colspan="8" class="px-4 py-10 text-center text-sm text-neutral-500">
                                    No tasks yet.@if ($canEdit) Click <b>+ Task</b> to start.@endif
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                {{-- Gantt chart --}}
                <div class="min-w-0 flex-1 overflow-x-auto" x-ref="chart">
                    <div class="relative" :style="`width: ${totalDays * px}px`">
                        {{-- Two-tier timescale --}}
                        <div class="sticky top-0 z-20 bg-neutral-100 text-[11px] text-neutral-600" :style="`height: ${headerH}px`">
                            <div class="relative h-1/2 border-b border-neutral-300">
                                <template x-for="seg in topTier" :key="seg.key">
                                    <div class="absolute top-0 h-full truncate border-r border-neutral-300 px-1 font-semibold leading-[18px]" :style="`left: ${seg.from * px}px; width: ${seg.days * px}px`" x-text="seg.label"></div>
                                </template>
                            </div>
                            <div class="relative h-1/2 border-b border-neutral-300">
                                <template x-for="seg in bottomTier" :key="seg.key">
                                    <div class="absolute top-0 h-full overflow-hidden border-r border-neutral-200 text-center leading-[18px]" :class="seg.weekend && 'bg-neutral-200/60'" :style="`left: ${seg.from * px}px; width: ${seg.days * px}px`" x-text="seg.label"></div>
                                </template>
                            </div>
                        </div>

                        <div class="relative" :style="`height: ${Math.max(visibleRows.length, 1) * rowH}px`">
                            {{-- Weekend shading (day view) and row lines --}}
                            <template x-if="scale === 'day'">
                                <div>
                                    <template x-for="seg in bottomTier.filter(s => s.weekend)" :key="'w' + seg.key">
                                        <div class="absolute top-0 h-full bg-neutral-100" :style="`left: ${seg.from * px}px; width: ${px}px`"></div>
                                    </template>
                                </div>
                            </template>
                            <template x-for="(row, i) in visibleRows" :key="'line' + row.id">
                                <div class="absolute left-0 w-full border-b border-neutral-100" :class="selectedId === row.id && 'bg-brand-50'" :style="`top: ${i * rowH}px; height: ${rowH}px`"></div>
                            </template>

                            {{-- Today --}}
                            <div x-show="todayIdx >= 0 && todayIdx <= totalDays" class="absolute top-0 z-10 h-full w-px bg-danger-500" :style="`left: ${(todayIdx + 0.5) * px}px`" title="Today"></div>

                            {{-- Dependency arrows (finish-to-start) --}}
                            <svg class="pointer-events-none absolute left-0 top-0 z-10" :width="totalDays * px" :height="visibleRows.length * rowH">
                                <defs><marker id="arrow" markerWidth="6" markerHeight="6" refX="5" refY="3" orient="auto"><path d="M0,0 L6,3 L0,6 z" fill="#6b7280"/></marker></defs>
                                <template x-for="link in links" :key="link.key">
                                    <path :d="link.d" fill="none" stroke="#6b7280" stroke-width="1.2" marker-end="url(#arrow)"/>
                                </template>
                            </svg>

                            {{-- Bars --}}
                            <template x-for="(row, i) in visibleRows" :key="'bar' + row.id">
                                <div class="absolute z-10" :style="`top: ${i * rowH}px; height: ${rowH}px; left: 0`">
                                    <template x-if="row.milestone">
                                        <div class="absolute flex items-center" :style="`left: ${(idx(row.start) + 0.5) * px - 7}px; top: ${rowH / 2 - 7}px`">
                                            <div class="h-3.5 w-3.5 rotate-45 bg-neutral-800" :title="row.name"></div>
                                            <span class="ml-2 whitespace-nowrap text-[11px] text-neutral-700" x-text="fmt(row.start)"></span>
                                        </div>
                                    </template>
                                    <template x-if="row.summary">
                                        <div class="absolute" :style="`left: ${idx(row.start) * px}px; width: ${row.duration * px}px; top: ${rowH / 2 - 5}px`" :title="`${row.name}: ${row.progress}%`">
                                            <div class="h-2.5 bg-neutral-700" style="clip-path: polygon(0 0, 100% 0, 100% 100%, calc(100% - 6px) 50%, 6px 50%, 0 100%)"></div>
                                        </div>
                                    </template>
                                    <template x-if="!row.milestone && !row.summary">
                                        <div class="absolute flex items-center" :style="`left: ${idx(row.start) * px}px; top: ${rowH / 2 - 8}px`">
                                            <div @click="selectedId = row.id" @dblclick="canEdit && openEdit(row)"
                                                class="relative h-4 cursor-pointer overflow-hidden rounded-sm border border-brand-600 bg-brand-300"
                                                :style="`width: ${Math.max(row.duration * px, 3)}px`" :title="`${row.name}\n${fmt(row.start)} – ${fmt(row.end)} · ${row.progress}%`">
                                                <div class="absolute inset-y-0 left-0 bg-brand-700" :style="`width: ${row.progress}%`"></div>
                                            </div>
                                            <span class="ml-1.5 whitespace-nowrap text-[11px] text-neutral-700" x-text="row.assignee || ''"></span>
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <p class="text-xs text-neutral-400">Tip: click a row to select it, double-click to edit. Summary tasks (with subtasks) take their dates and progress from their subtasks.</p>

        {{-- Hidden form for outline buttons --}}
        <form x-ref="moveForm" method="POST" class="hidden">@csrf<input type="hidden" name="direction" x-ref="moveDir"></form>

        @if ($canEdit)
            {{-- Task Information dialog --}}
            <div x-show="dialog" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" @keydown.escape.window="dialog = false">
                <div class="w-full max-w-xl rounded-lg bg-white shadow-xl" @click.outside="dialog = false">
                    <form method="POST" :action="form.id ? `{{ url('projects/'.$project->id.'/tasks') }}/${form.id}` : @js(route('projects.tasks.store', $project))" class="space-y-4 p-6">
                        @csrf
                        <template x-if="form.id"><input type="hidden" name="_method" value="PUT"></template>
                        <h3 class="text-lg font-semibold" x-text="form.id ? 'Task Information' : (form.is_milestone ? 'New Milestone' : 'New Task')"></h3>
                        <div>
                            <x-input-label value="Task name" />
                            <input name="name" x-model="form.name" required maxlength="200" class="mt-1 block w-full rounded-md border-neutral-300 text-sm shadow-sm">
                        </div>
                        <label class="flex items-center gap-2 text-sm">
                            <input type="checkbox" name="is_milestone" value="1" x-model="form.is_milestone" class="rounded text-brand-600"> Milestone (single date)
                        </label>
                        <p x-show="form.summary" class="rounded bg-neutral-50 px-3 py-2 text-xs text-neutral-500">This is a summary task: the chart shows the dates and progress of its subtasks. The values below are only used if all subtasks are removed.</p>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <x-input-label value="Start" />
                                <input type="date" name="start_date" x-model="form.start_date" required class="mt-1 block w-full rounded-md border-neutral-300 text-sm shadow-sm">
                            </div>
                            <div x-show="!form.is_milestone">
                                <x-input-label value="Finish" />
                                <input type="date" name="end_date" x-model="form.end_date" :min="form.start_date" class="mt-1 block w-full rounded-md border-neutral-300 text-sm shadow-sm">
                            </div>
                            <div x-show="!form.is_milestone">
                                <x-input-label value="% Complete" />
                                <div class="mt-1 flex items-center gap-2">
                                    <input type="range" name="progress" min="0" max="100" step="5" x-model="form.progress" class="flex-1">
                                    <span class="w-10 text-right text-sm" x-text="form.progress + '%'"></span>
                                </div>
                            </div>
                            <div>
                                <x-input-label value="Resource (PIC)" />
                                <select name="assignee_id" x-model="form.assignee_id" class="mt-1 block w-full rounded-md border-neutral-300 text-sm shadow-sm">
                                    <option value="">—</option>
                                    @foreach ($employees as $e)
                                        <option value="{{ $e->id }}">{{ $e->full_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <x-input-label value="Summary task (parent)" />
                                <select name="parent_id" x-model="form.parent_id" class="mt-1 block w-full rounded-md border-neutral-300 text-sm shadow-sm">
                                    <option value="">— (top level)</option>
                                    <template x-for="r in rows.filter(r => !form.id || !isSelfOrDescendant(form.id, r.id))" :key="'p' + r.id">
                                        <option :value="r.id" x-text="`${r.wbs}  ${r.name}`" :selected="String(r.id) === String(form.parent_id)"></option>
                                    </template>
                                </select>
                            </div>
                            <div>
                                <x-input-label value="Predecessor (finish-to-start)" />
                                <select name="predecessor_id" x-model="form.predecessor_id" class="mt-1 block w-full rounded-md border-neutral-300 text-sm shadow-sm">
                                    <option value="">—</option>
                                    <template x-for="r in rows.filter(r => r.id !== form.id)" :key="'d' + r.id">
                                        <option :value="r.id" x-text="`${r.wbs}  ${r.name}`" :selected="String(r.id) === String(form.predecessor_id)"></option>
                                    </template>
                                </select>
                            </div>
                        </div>
                        <div>
                            <x-input-label value="Notes" />
                            <textarea name="notes" x-model="form.notes" rows="2" maxlength="2000" class="mt-1 block w-full rounded-md border-neutral-300 text-sm shadow-sm"></textarea>
                        </div>
                        <div class="flex items-center justify-between">
                            <div>
                                <template x-if="form.id">
                                    <button type="button" @click="if (confirm(form.summary ? 'Delete this task AND all its subtasks?' : 'Delete this task?')) $refs.deleteForm.submit()" class="text-sm text-danger-600 hover:underline">Delete task</button>
                                </template>
                            </div>
                            <div class="flex gap-2">
                                <x-secondary-button type="button" @click="dialog = false">Cancel</x-secondary-button>
                                <x-primary-button>Save</x-primary-button>
                            </div>
                        </div>
                    </form>
                    <form x-ref="deleteForm" method="POST" :action="`{{ url('projects/'.$project->id.'/tasks') }}/${form.id}`" class="hidden">@csrf @method('DELETE')</form>
                </div>
            </div>
        @endif

        @if ($canManage)
            <div x-show="settings" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" @keydown.escape.window="settings = false">
                <div class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-lg bg-white p-6 shadow-xl" @click.outside="settings = false">
                    <form method="POST" action="{{ route('projects.update', $project) }}" class="space-y-4">
                        @csrf @method('PUT')
                        <h3 class="text-lg font-semibold">Project Settings</h3>
                        <div>
                            <x-input-label value="Project name" />
                            <x-text-input name="name" class="mt-1 block w-full" :value="old('name', $project->name)" required maxlength="150" />
                        </div>
                        <div>
                            <x-input-label value="Description" />
                            <textarea name="description" rows="2" class="mt-1 block w-full rounded-md border-neutral-300 text-sm shadow-sm">{{ old('description', $project->description) }}</textarea>
                        </div>
                        @include('projects._visibility', ['project' => $project, 'hasTeam' => $hasTeam])
                        <div x-data="{ q: '' }">
                            <x-input-label value="Editors (may add and change tasks)" />
                            <input type="search" x-model="q" placeholder="Search user..." class="mt-1 block w-full rounded-md border-neutral-300 text-sm shadow-sm">
                            <div class="mt-2 max-h-40 space-y-1 overflow-y-auto rounded-md border border-neutral-200 p-2">
                                @php $memberIds = $project->members->pluck('id')->all(); @endphp
                                @foreach ($users as $u)
                                    <label class="flex items-center gap-2 text-sm" x-show="@js(strtolower($u->name)).includes(q.toLowerCase())">
                                        <input type="checkbox" name="member_ids[]" value="{{ $u->id }}" @checked(in_array($u->id, $memberIds)) class="rounded text-brand-600"> {{ $u->name }}
                                    </label>
                                @endforeach
                            </div>
                            <p class="mt-1 text-xs text-neutral-500">Editors can always open the project, whatever the visibility.</p>
                        </div>
                        <div class="flex justify-end gap-2">
                            <x-secondary-button type="button" @click="settings = false">Cancel</x-secondary-button>
                            <x-primary-button>Save</x-primary-button>
                        </div>
                    </form>
                    <form method="POST" action="{{ route('projects.destroy', $project) }}" class="mt-4 border-t border-neutral-200 pt-4" onsubmit="return confirm('Delete this project and all its tasks?')">
                        @csrf @method('DELETE')
                        <button class="text-sm text-danger-600 hover:underline">Delete project</button>
                    </form>
                </div>
            </div>
        @endif
    </div>

    <script>
        function projectGantt(rows, opts) {
            const DAY = 86400000;
            const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            const DOW = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
            const utc = (s) => { const [y, m, d] = s.split('-').map(Number); return Date.UTC(y, m - 1, d); };
            const iso = (t) => new Date(t).toISOString().slice(0, 10);
            const todayIso = () => { const n = new Date(); return iso(Date.UTC(n.getFullYear(), n.getMonth(), n.getDate())); };

            return {
                rows, canEdit: opts.canEdit,
                scale: localStorage.getItem('projectGanttScale') || 'day',
                collapsed: {}, selectedId: null, dialog: false, settings: false, form: {},
                rowH: 30, headerH: 40,
                get px() { return { day: 28, week: 9, month: 3 }[this.scale]; },
                get selected() { return this.rows.find(r => r.id === this.selectedId) || null; },
                get visibleRows() {
                    const hidden = new Set();
                    return this.rows.filter(r => {
                        if (r.parent_id && (hidden.has(r.parent_id) || this.collapsed[r.parent_id])) { hidden.add(r.id); return false; }
                        return true;
                    });
                },
                // Timeline range: padded around the tasks, snapped to a week / month / year start.
                get origin() {
                    let min = this.rows.length ? Math.min(...this.rows.map(r => utc(r.start))) : utc(todayIso());
                    min = Math.min(min, utc(todayIso())) - 7 * DAY;
                    const d = new Date(min);
                    if (this.scale === 'day' || this.scale === 'week') return min - ((d.getUTCDay() + 6) % 7) * DAY;
                    if (this.scale === 'month') return Date.UTC(d.getUTCFullYear(), 0, 1);
                    return min;
                },
                get totalDays() {
                    let max = this.rows.length ? Math.max(...this.rows.map(r => utc(r.end))) : utc(todayIso());
                    max = Math.max(max, utc(todayIso()));
                    const pad = { day: 21, week: 60, month: 180 }[this.scale];
                    return Math.max(Math.round((max - this.origin) / DAY) + pad, Math.ceil(1200 / this.px));
                },
                get todayIdx() { return this.idx(todayIso()); },
                idx(s) { return Math.round((utc(s) - this.origin) / DAY); },
                tiers(keyFn, labelFn) {
                    const out = [];
                    for (let i = 0; i < this.totalDays; i++) {
                        const d = new Date(this.origin + i * DAY);
                        const key = keyFn(d);
                        const last = out[out.length - 1];
                        if (last && last.key === key) last.days++;
                        else out.push({ key, from: i, days: 1, label: labelFn(d), weekend: d.getUTCDay() === 0 || d.getUTCDay() === 6 });
                    }
                    return out;
                },
                get topTier() {
                    if (this.scale === 'month') return this.tiers(d => d.getUTCFullYear(), d => d.getUTCFullYear());
                    return this.tiers(d => d.getUTCFullYear() * 100 + d.getUTCMonth(), d => `${MONTHS[d.getUTCMonth()]} ${d.getUTCFullYear()}`);
                },
                get bottomTier() {
                    if (this.scale === 'day') return this.tiers(d => d.getTime(), d => `${DOW[d.getUTCDay()][0]} ${d.getUTCDate()}`);
                    if (this.scale === 'week') return this.tiers(d => Math.floor((d.getTime() - this.origin) / (7 * DAY)), d => `${d.getUTCDate()}/${d.getUTCMonth() + 1}`);
                    return this.tiers(d => d.getUTCFullYear() * 100 + d.getUTCMonth(), d => MONTHS[d.getUTCMonth()]);
                },
                get links() {
                    const pos = {};
                    this.visibleRows.forEach((r, i) => pos[r.id] = { r, i });
                    const out = [];
                    this.visibleRows.forEach((r, i) => {
                        const p = r.predecessor_id && pos[r.predecessor_id];
                        if (!p) return;
                        const x1 = (this.idx(p.r.end) + 1) * this.px - (p.r.milestone ? this.px / 2 - 7 : 0);
                        const y1 = p.i * this.rowH + this.rowH / 2;
                        const x2 = this.idx(r.start) * this.px + (r.milestone ? this.px / 2 - 8 : 0);
                        const y2 = i * this.rowH + (y1 < i * this.rowH ? 5 : this.rowH - 5);
                        const below = i > p.i;
                        const yEdge = i * this.rowH + (below ? this.rowH / 2 - 8 : this.rowH / 2 + 8);
                        const d = x2 + 6 >= x1 + 4
                            ? `M${x1},${y1} H${x2 + 6} V${yEdge}`
                            : `M${x1},${y1} H${x1 + 8} V${(p.i + (below ? 1 : 0)) * this.rowH} H${x2 - 10} V${i * this.rowH + this.rowH / 2} H${x2}`;
                        out.push({ key: `${p.r.id}-${r.id}`, d });
                    });
                    return out;
                },
                init() {
                    try { this.collapsed = JSON.parse(localStorage.getItem('projectGanttCollapsed{{ $project->id }}') || '{}'); } catch (e) {}
                    const keep = Number(sessionStorage.getItem('projectGanttSelect'));
                    if (keep) { this.selectedId = keep; sessionStorage.removeItem('projectGanttSelect'); }
                    this.$nextTick(() => this.scrollToToday());
                    @if ($errors->any() && old('visibility'))
                        this.settings = true;
                    @endif
                    @if ($errors->any() && old('name') !== null && ! old('visibility'))
                        this.form = { id: null, name: @js(old('name')), start_date: @js(old('start_date')), end_date: @js(old('end_date')), progress: @js((int) old('progress', 0)),
                            is_milestone: @js((bool) old('is_milestone')), assignee_id: @js(old('assignee_id')), parent_id: @js(old('parent_id')), predecessor_id: @js(old('predecessor_id')), notes: @js(old('notes')) };
                        this.dialog = true;
                    @endif
                },
                setScale(s) { this.scale = s; localStorage.setItem('projectGanttScale', s); this.$nextTick(() => this.scrollToToday()); },
                scrollToToday() { if (this.$refs.chart) this.$refs.chart.scrollLeft = Math.max(this.todayIdx * this.px - 120, 0); },
                toggle(id) {
                    this.collapsed[id] = !this.collapsed[id];
                    localStorage.setItem('projectGanttCollapsed{{ $project->id }}', JSON.stringify(this.collapsed));
                },
                fmt(s) { const d = new Date(utc(s)); return `${DOW[d.getUTCDay()]} ${String(d.getUTCDate()).padStart(2, '0')}/${String(d.getUTCMonth() + 1).padStart(2, '0')}/${String(d.getUTCFullYear()).slice(2)}`; },
                isSelfOrDescendant(rootId, id) {
                    let r = this.rows.find(x => x.id === id);
                    while (r) { if (r.id === rootId) return true; r = this.rows.find(x => x.id === r.parent_id); }
                    return false;
                },
                openNew(parentId, milestone = false) {
                    const sel = this.selected;
                    const start = sel && !parentId ? iso(utc(sel.end) + DAY) : (parentId && sel ? sel.start : todayIso());
                    this.form = { id: null, name: '', start_date: start, end_date: milestone ? start : iso(utc(start) + 4 * DAY), progress: 0,
                        is_milestone: milestone, assignee_id: '', parent_id: parentId ?? (sel ? sel.parent_id ?? '' : ''),
                        predecessor_id: sel && !parentId ? sel.id : '', notes: '', summary: false };
                    this.dialog = true;
                },
                openEdit(row) {
                    this.selectedId = row.id;
                    this.form = { id: row.id, name: row.name, start_date: row.own_start, end_date: row.own_end, progress: row.own_progress,
                        is_milestone: row.is_milestone, assignee_id: row.assignee_id ?? '', parent_id: row.parent_id ?? '',
                        predecessor_id: row.predecessor_id ?? '', notes: row.notes ?? '', summary: row.summary };
                    this.dialog = true;
                },
                move(direction) {
                    if (!this.selected) return;
                    this.$refs.moveForm.action = `{{ url('projects/'.$project->id.'/tasks') }}/${this.selected.id}/move`;
                    this.$refs.moveDir.value = direction;
                    sessionStorage.setItem('projectGanttSelect', this.selected.id);
                    this.$refs.moveForm.submit();
                },
            };
        }
    </script>
</x-app-layout>
