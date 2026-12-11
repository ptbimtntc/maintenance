<?php

namespace App\Http\Controllers;

use App\Enums\RoleName;
use App\Models\Employee;
use App\Models\Project;
use App\Models\ProjectTask;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Project scheduling with an MS-Project-style task sheet + Gantt chart.
 * Visibility per project is chosen by its owner (see Project::scopeVisibleTo).
 */
class ProjectController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('create', Project::class);

        $user = $request->user();
        $projects = Project::query()->visibleTo($user)
            ->with('owner')
            ->withCount('tasks')
            ->withMin('tasks', 'start_date')
            ->withMax('tasks', 'end_date')
            ->withAvg('tasks', 'progress')
            ->latest()
            ->get();

        return view('projects.index', [
            'mine' => $projects->where('owner_id', $user->id),
            'shared' => $projects->where('owner_id', '!=', $user->id),
            'hasTeam' => $this->hasTeam($user),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Project::class);

        $project = Project::create($this->validateSettings($request) + ['owner_id' => $request->user()->id]);

        return redirect()->route('projects.show', $project)->with('status', 'Project created - add your first task.');
    }

    public function show(Request $request, Project $project): View
    {
        $this->authorize('view', $project);

        $project->load(['owner', 'members', 'tasks.assignee']);
        $user = $request->user();

        return view('projects.show', [
            'project' => $project,
            'rows' => $this->rows($project->tasks),
            'canEdit' => $user->can('edit', $project),
            'canManage' => $user->can('manage', $project),
            'hasTeam' => $this->hasTeam($project->owner),
            'employees' => Employee::query()->orderBy('full_name')->get(['id', 'full_name']),
            'users' => User::query()->whereKeyNot($project->owner_id)
                ->whereDoesntHave('roles', fn ($r) => $r->where('name', RoleName::Guest->value))
                ->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, Project $project): RedirectResponse
    {
        $this->authorize('manage', $project);

        $data = $this->validateSettings($request, $project->owner);
        $memberIds = $request->validate([
            'member_ids' => ['nullable', 'array'],
            'member_ids.*' => ['integer', 'exists:users,id'],
        ])['member_ids'] ?? [];

        $project->update($data);
        $project->members()->sync(array_diff(array_map('intval', $memberIds), [$project->owner_id]));

        return back()->with('status', 'Project settings saved.');
    }

    public function destroy(Project $project): RedirectResponse
    {
        $this->authorize('manage', $project);

        $project->delete();

        return redirect()->route('projects.index')->with('status', 'Project deleted.');
    }

    public function storeTask(Request $request, Project $project): RedirectResponse
    {
        $this->authorize('edit', $project);

        $data = $this->validateTask($request, $project);
        $data['position'] = ($project->tasks()->where('parent_id', $data['parent_id'] ?? null)->max('position') ?? -1) + 1;

        $project->tasks()->create($data);

        return back()->with('status', 'Task added.');
    }

    public function updateTask(Request $request, Project $project, ProjectTask $task): RedirectResponse
    {
        $this->authorize('edit', $project);
        abort_unless($task->project_id === $project->id, 404);

        $data = $this->validateTask($request, $project, $task);

        if (($data['parent_id'] ?? null) !== $task->parent_id) {
            $data['position'] = ($project->tasks()->where('parent_id', $data['parent_id'] ?? null)->max('position') ?? -1) + 1;
        }

        $task->update($data);

        return back()->with('status', 'Task updated.');
    }

    public function destroyTask(Project $project, ProjectTask $task): RedirectResponse
    {
        $this->authorize('edit', $project);
        abort_unless($task->project_id === $project->id, 404);

        $task->delete(); // subtasks go with it (cascade)

        return back()->with('status', 'Task deleted.');
    }

    /** up | down | indent | outdent - the MS Project outline buttons. */
    public function moveTask(Request $request, Project $project, ProjectTask $task): RedirectResponse
    {
        $this->authorize('edit', $project);
        abort_unless($task->project_id === $project->id, 404);

        $direction = $request->validate(['direction' => ['required', Rule::in(['up', 'down', 'indent', 'outdent'])]])['direction'];

        DB::transaction(function () use ($project, $task, $direction) {
            $siblings = $project->tasks()->where('parent_id', $task->parent_id)->get()->values();
            $index = $siblings->search(fn ($t) => $t->id === $task->id);

            if ($direction === 'up' || $direction === 'down') {
                $swap = $siblings->get($direction === 'up' ? $index - 1 : $index + 1);
                if ($index === false || ! $swap) {
                    return;
                }
                $ordered = $siblings->all();
                [$ordered[$index], $ordered[$siblings->search($swap)]] = [$swap, $task];
                $this->renumber(collect($ordered));
            } elseif ($direction === 'indent') {
                $newParent = $index > 0 ? $siblings->get($index - 1) : null;
                if (! $newParent) {
                    return;
                }
                $task->update([
                    'parent_id' => $newParent->id,
                    'position' => ($newParent->children()->max('position') ?? -1) + 1,
                ]);
            } elseif ($task->parent_id) { // outdent: becomes the sibling right after its parent
                $parent = $task->parent;
                $task->update(['parent_id' => $parent->parent_id]);
                $level = $project->tasks()->where('parent_id', $parent->parent_id)->whereKeyNot($task->id)->get()->values();
                $at = $level->search(fn ($t) => $t->id === $parent->id) + 1;
                $level->splice($at, 0, [$task]);
                $this->renumber($level);
            }
        });

        return back();
    }

    private function renumber(Collection $tasks): void
    {
        $tasks->values()->each(fn (ProjectTask $t, int $i) => $t->position === $i ?: $t->update(['position' => $i]));
    }

    private function validateSettings(Request $request, ?User $owner = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'visibility' => ['required', Rule::in(Project::VISIBILITIES)],
            'share_superiors' => ['nullable', 'boolean'],
            'share_team' => ['nullable', 'boolean'],
        ]);

        $owner ??= $request->user();
        $data['share_superiors'] = $data['visibility'] === 'limited' && $request->boolean('share_superiors');
        $data['share_team'] = $data['visibility'] === 'limited' && $request->boolean('share_team') && $this->hasTeam($owner);

        if ($data['visibility'] === 'limited' && ! $data['share_superiors'] && ! $data['share_team']) {
            throw ValidationException::withMessages(['visibility' => 'Choose at least "My superiors" or "My team".']);
        }

        return $data;
    }

    private function validateTask(Request $request, Project $project, ?ProjectTask $task = null): array
    {
        $inProject = fn (string $col) => Rule::exists('project_tasks', 'id')->where('project_id', $project->id);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'progress' => ['nullable', 'integer', 'between:0,100'],
            'is_milestone' => ['nullable', 'boolean'],
            'assignee_id' => ['nullable', 'integer', 'exists:employees,id'],
            'parent_id' => ['nullable', 'integer', $inProject('parent_id')],
            'predecessor_id' => ['nullable', 'integer', $inProject('predecessor_id')],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $data['is_milestone'] = $request->boolean('is_milestone');
        $data['progress'] = (int) ($data['progress'] ?? 0);
        $data['end_date'] = $data['is_milestone'] || empty($data['end_date']) ? $data['start_date'] : $data['end_date'];
        $data['parent_id'] = isset($data['parent_id']) ? (int) $data['parent_id'] : null;
        $data['predecessor_id'] = isset($data['predecessor_id']) ? (int) $data['predecessor_id'] : null;

        if ($task) {
            if ($data['parent_id'] && $task->isSelfOrDescendant($data['parent_id'])) {
                throw ValidationException::withMessages(['parent_id' => 'A task cannot be placed under itself or its own subtask.']);
            }
            if ($data['predecessor_id'] === $task->id) {
                throw ValidationException::withMessages(['predecessor_id' => 'A task cannot depend on itself.']);
            }
        }

        return $data;
    }

    private function hasTeam(?User $user): bool
    {
        return $user?->employee?->directReports()->exists() ?? false;
    }

    /**
     * Flatten the task tree in outline order, with WBS number, depth and
     * summary roll-ups (dates span the children, progress weighted by duration).
     *
     * @return array<int, array<string, mixed>>
     */
    private function rows(Collection $tasks): array
    {
        $byParent = $tasks->groupBy(fn ($t) => $t->parent_id ?? 0);
        $rows = [];

        $walk = function (int $parentId, int $depth, string $prefix) use (&$walk, &$rows, $byParent): array {
            $span = ['start' => null, 'end' => null, 'work' => 0, 'done' => 0];

            foreach (($byParent[$parentId] ?? collect())->values() as $i => $task) {
                $wbs = $prefix.($i + 1);
                $at = count($rows);
                $rows[] = null; // reserve slot so children come after their parent
                $child = $walk($task->id, $depth + 1, $wbs.'.');
                $isSummary = $child['start'] !== null;

                $start = $isSummary ? $child['start'] : $task->start_date->copy();
                $end = $isSummary ? $child['end'] : $task->end_date->copy();
                $days = (int) round($start->diffInDays($end)) + 1;
                $progress = $isSummary
                    ? ($child['work'] > 0 ? (int) round($child['done'] / $child['work']) : 0)
                    : $task->progress;

                $rows[$at] = [
                    'id' => $task->id,
                    'wbs' => $wbs,
                    'depth' => $depth,
                    'parent_id' => $task->parent_id,
                    'name' => $task->name,
                    'start' => $start->toDateString(),
                    'end' => $end->toDateString(),
                    'own_start' => $task->start_date->toDateString(),
                    'own_end' => $task->end_date->toDateString(),
                    'duration' => $task->is_milestone && ! $isSummary ? 0 : $days,
                    'progress' => $progress,
                    'own_progress' => $task->progress,
                    'milestone' => $task->is_milestone && ! $isSummary,
                    'is_milestone' => $task->is_milestone,
                    'summary' => $isSummary,
                    'assignee_id' => $task->assignee_id,
                    'assignee' => $task->assignee?->full_name,
                    'predecessor_id' => $task->predecessor_id,
                    'notes' => $task->notes,
                ];

                $weight = max($days, 1);
                $span['start'] = $span['start'] === null || $start->lt($span['start']) ? $start : $span['start'];
                $span['end'] = $span['end'] === null || $end->gt($span['end']) ? $end : $span['end'];
                $span['work'] += $weight;
                $span['done'] += $weight * $progress;
            }

            return $span;
        };

        $walk(0, 0, '');

        $wbsById = collect($rows)->pluck('wbs', 'id');
        foreach ($rows as &$row) {
            $row['predecessor'] = $row['predecessor_id'] ? $wbsById[$row['predecessor_id']] ?? null : null;
        }

        return $rows;
    }
}
