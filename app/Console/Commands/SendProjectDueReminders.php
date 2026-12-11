<?php

namespace App\Console\Commands;

use App\Models\ProjectTask;
use App\Notifications\ProjectTasksDue;
use Illuminate\Console\Command;

class SendProjectDueReminders extends Command
{
    protected $signature = 'app:send-project-due-reminders';

    protected $description = 'Email each project owner about unfinished tasks due tomorrow (H-1) or today (H). Safe to run repeatedly - each reminder is sent once per due date.';

    public function handle(): int
    {
        $today = now()->startOfDay();
        $tomorrow = $today->copy()->addDay();

        // Leaf tasks only: summary rows roll up from their subtasks.
        $tasks = ProjectTask::query()
            ->where('progress', '<', 100)
            ->whereDoesntHave('children')
            ->where(fn ($q) => $q
                ->where(fn ($t) => $t->whereDate('end_date', $tomorrow)
                    ->where(fn ($n) => $n->whereNull('due_tomorrow_notified_for')->orWhereColumn('due_tomorrow_notified_for', '!=', 'end_date')))
                ->orWhere(fn ($t) => $t->whereDate('end_date', $today)
                    ->where(fn ($n) => $n->whereNull('due_today_notified_for')->orWhereColumn('due_today_notified_for', '!=', 'end_date'))))
            ->with(['project.owner', 'assignee'])
            ->orderBy('end_date')
            ->get();

        if ($tasks->isEmpty()) {
            $this->info('No project tasks due today or tomorrow.');

            return self::SUCCESS;
        }

        foreach ($tasks->groupBy(fn (ProjectTask $t) => $t->project->owner_id) as $ownerTasks) {
            $owner = $ownerTasks->first()->project->owner;
            if (! $owner) {
                continue;
            }

            $owner->notify(new ProjectTasksDue(
                $ownerTasks->filter(fn ($t) => $t->end_date->isSameDay($today))->values(),
                $ownerTasks->filter(fn ($t) => $t->end_date->isSameDay($tomorrow))->values(),
            ));
        }

        foreach ($tasks as $task) {
            $column = $task->end_date->isSameDay($today) ? 'due_today_notified_for' : 'due_tomorrow_notified_for';
            $task->forceFill([$column => $task->end_date])->saveQuietly();
        }

        $this->info("Sent reminders for {$tasks->count()} project task(s).");

        return self::SUCCESS;
    }
}
