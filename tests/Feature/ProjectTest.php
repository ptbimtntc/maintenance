<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\Employee;
use App\Models\Project;
use App\Models\ProjectTask;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function staff(?Employee $supervisor = null): User
    {
        $user = User::factory()->create();
        $user->assignRole(RoleName::MaintenanceStaff->value);
        Employee::factory()->create(['user_id' => $user->id, 'supervisor_id' => $supervisor?->id]);

        return $user->fresh();
    }

    private function project(User $owner, array $attrs = []): Project
    {
        return Project::create($attrs + ['name' => 'Shutdown', 'owner_id' => $owner->id, 'visibility' => 'private']);
    }

    public function test_staff_can_create_a_project_and_open_it(): void
    {
        $user = $this->staff();

        $this->actingAs($user)->post(route('projects.store'), ['name' => 'Overhaul', 'visibility' => 'private'])->assertRedirect();
        $project = Project::firstOrFail();

        $this->assertSame($user->id, $project->owner_id);
        $this->actingAs($user)->get(route('projects.show', $project))->assertOk()->assertSee('Overhaul')->assertSee('Panduan Menu Project');
        $this->actingAs($user)->get(route('projects.index'))->assertOk()->assertSee('Overhaul')->assertSee('Panduan Menu Project');
    }

    public function test_guest_cannot_open_projects(): void
    {
        $guest = User::factory()->create();
        $guest->assignRole(RoleName::Guest->value);

        $this->actingAs($guest)->getJson(route('projects.index'))->assertForbidden();
    }

    public function test_visibility_rules(): void
    {
        $boss = $this->staff();
        $lead = $this->staff($boss->employee);
        $member = $this->staff($lead->employee);
        $stranger = $this->staff();

        $private = $this->project($lead);
        $superiors = $this->project($lead, ['visibility' => 'limited', 'share_superiors' => true]);
        $team = $this->project($lead, ['visibility' => 'limited', 'share_team' => true]);
        $everyone = $this->project($lead, ['visibility' => 'everyone']);
        $memberUp = $this->project($member, ['visibility' => 'limited', 'share_superiors' => true]);

        $ids = fn (User $u) => Project::visibleTo($u)->pluck('id')->sort()->values()->all();

        $this->assertSame([$superiors->id, $everyone->id, $memberUp->id], $ids($boss)); // incl. two levels down
        $this->assertSame([$team->id, $everyone->id, $memberUp->id], $ids($member)); // own included
        $this->assertSame([$everyone->id], $ids($stranger));
        $this->assertCount(5, $ids($lead)); // own 4 + subordinate's "superiors" project

        $this->actingAs($stranger)->get(route('projects.show', $private))->assertForbidden();
    }

    public function test_limited_needs_a_choice_and_team_requires_reports(): void
    {
        $user = $this->staff();

        $this->actingAs($user)->post(route('projects.store'), ['name' => 'X', 'visibility' => 'limited'])->assertSessionHasErrors('visibility');
        $this->actingAs($user)->post(route('projects.store'), ['name' => 'X', 'visibility' => 'limited', 'share_team' => 1])->assertSessionHasErrors('visibility');
    }

    public function test_editors_can_change_tasks_but_viewers_cannot(): void
    {
        $owner = $this->staff();
        $editor = $this->staff();
        $viewer = $this->staff();
        $project = $this->project($owner, ['visibility' => 'everyone']);

        $this->actingAs($owner)->put(route('projects.update', $project), [
            'name' => 'Shutdown', 'visibility' => 'everyone', 'member_ids' => [$editor->id],
        ])->assertSessionHasNoErrors();

        $task = ['name' => 'Isolate', 'start_date' => '2026-12-01', 'end_date' => '2026-12-03'];
        $this->actingAs($viewer)->post(route('projects.tasks.store', $project), $task)->assertForbidden();
        $this->actingAs($editor)->post(route('projects.tasks.store', $project), $task)->assertRedirect();
        $this->assertSame(1, $project->tasks()->count());

        // Editors may not change settings.
        $this->actingAs($editor)->put(route('projects.update', $project), ['name' => 'Hijack', 'visibility' => 'private'])->assertForbidden();
    }

    public function test_outline_and_summary_rollup(): void
    {
        $owner = $this->staff();
        $project = $this->project($owner);
        $a = ProjectTask::create(['project_id' => $project->id, 'name' => 'Phase', 'start_date' => '2026-12-01', 'end_date' => '2026-12-01', 'position' => 0]);
        $b = ProjectTask::create(['project_id' => $project->id, 'name' => 'Step 1', 'start_date' => '2026-12-02', 'end_date' => '2026-12-05', 'progress' => 100, 'position' => 1]);
        $c = ProjectTask::create(['project_id' => $project->id, 'name' => 'Step 2', 'start_date' => '2026-12-06', 'end_date' => '2026-12-09', 'progress' => 0, 'position' => 2]);

        $this->actingAs($owner)->post(route('projects.tasks.move', [$project, $b]), ['direction' => 'indent']);
        $this->assertSame($a->id, $b->fresh()->parent_id);
        $this->actingAs($owner)->post(route('projects.tasks.move', [$project, $c]), ['direction' => 'indent']);
        $this->assertSame($a->id, $c->fresh()->parent_id); // previous sibling at top level is the phase
        $this->actingAs($owner)->post(route('projects.tasks.move', [$project, $c]), ['direction' => 'indent']);
        $this->assertSame($b->id, $c->fresh()->parent_id);
        $this->actingAs($owner)->post(route('projects.tasks.move', [$project, $c]), ['direction' => 'outdent']);
        $this->assertSame($a->id, $c->fresh()->parent_id);

        $response = $this->actingAs($owner)->get(route('projects.show', $project));
        $rows = collect($response->viewData('rows'))->keyBy('id');
        $this->assertSame(['1', '1.1', '1.2'], $rows->pluck('wbs')->values()->all());
        $this->assertTrue($rows[$a->id]['summary']);
        $this->assertSame('2026-12-02', $rows[$a->id]['start']);
        $this->assertSame('2026-12-09', $rows[$a->id]['end']);
        $this->assertSame(50, $rows[$a->id]['progress']);

        // Cannot become its own descendant.
        $this->actingAs($owner)->put(route('projects.tasks.update', [$project, $a]), ['name' => 'Phase', 'start_date' => '2026-12-01', 'parent_id' => $b->id])
            ->assertSessionHasErrors('parent_id');
    }
}
