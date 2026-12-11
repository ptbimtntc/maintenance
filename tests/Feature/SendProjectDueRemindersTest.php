<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\ProjectTask;
use App\Models\User;
use App\Notifications\ProjectTasksDue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SendProjectDueRemindersTest extends TestCase
{
    use RefreshDatabase;

    private function task(Project $project, string $name, $end, array $attrs = []): ProjectTask
    {
        return ProjectTask::create($attrs + [
            'project_id' => $project->id, 'name' => $name,
            'start_date' => now()->subDays(5)->toDateString(), 'end_date' => $end->toDateString(),
        ]);
    }

    public function test_owner_is_emailed_once_about_tasks_due_today_and_tomorrow(): void
    {
        Notification::fake();
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $project = Project::create(['name' => 'Shutdown', 'owner_id' => $owner->id, 'visibility' => 'private']);
        $project->members()->attach($other);

        $today = $this->task($project, 'Today', now());
        $tomorrow = $this->task($project, 'Tomorrow', now()->addDay());
        $this->task($project, 'Done', now(), ['progress' => 100]);
        $this->task($project, 'Later', now()->addDays(2));
        $parent = $this->task($project, 'Phase', now());
        $this->task($project, 'Child', now()->addDays(3), ['parent_id' => $parent->id]);

        $this->artisan('app:send-project-due-reminders')->assertSuccessful();

        Notification::assertSentToTimes($owner, ProjectTasksDue::class, 1);
        Notification::assertSentTo($owner, ProjectTasksDue::class, function (ProjectTasksDue $n, array $channels) use ($owner, $today, $tomorrow) {
            return in_array('mail', $channels, true)
                && $n->dueToday->pluck('id')->all() === [$today->id]
                && $n->dueTomorrow->pluck('id')->all() === [$tomorrow->id]
                && $n->toMail($owner)->subject !== null;
        });
        Notification::assertNotSentTo($other, ProjectTasksDue::class);

        Notification::fake();
        $this->artisan('app:send-project-due-reminders')->assertSuccessful();
        Notification::assertNothingSent();
    }

    public function test_tomorrow_task_is_reminded_again_on_its_due_day_and_after_rescheduling(): void
    {
        Notification::fake();
        $owner = User::factory()->create();
        $project = Project::create(['name' => 'P', 'owner_id' => $owner->id, 'visibility' => 'private']);
        $task = $this->task($project, 'T', now()->addDay());

        $this->artisan('app:send-project-due-reminders');
        $this->travel(1)->days();
        Notification::fake();
        $this->artisan('app:send-project-due-reminders');
        Notification::assertSentTo($owner, ProjectTasksDue::class, fn ($n) => $n->dueToday->pluck('id')->all() === [$task->id]);

        $task->update(['end_date' => now()->addDay()->toDateString()]);
        Notification::fake();
        $this->artisan('app:send-project-due-reminders');
        Notification::assertSentTo($owner, ProjectTasksDue::class, fn ($n) => $n->dueTomorrow->pluck('id')->all() === [$task->id]);
    }
}
