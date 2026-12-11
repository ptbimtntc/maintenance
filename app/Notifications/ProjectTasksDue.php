<?php

namespace App\Notifications;

use App\Models\ProjectTask;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

class ProjectTasksDue extends Notification
{
    /**
     * @param  Collection<int, ProjectTask>  $dueToday
     * @param  Collection<int, ProjectTask>  $dueTomorrow
     */
    public function __construct(
        public readonly Collection $dueToday,
        public readonly Collection $dueTomorrow,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toArray(object $notifiable): array
    {
        $parts = array_filter([
            $this->dueToday->isNotEmpty() ? $this->dueToday->count().' due today' : null,
            $this->dueTomorrow->isNotEmpty() ? $this->dueTomorrow->count().' due tomorrow' : null,
        ]);

        return [
            'title' => 'Project tasks due',
            'message' => 'Project tasks: '.implode(', ', $parts).'.',
            'url' => $this->url(),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $count = $this->dueToday->count() + $this->dueTomorrow->count();

        $mail = (new MailMessage)
            ->subject("Project reminder: {$count} task(s) due today/tomorrow")
            ->greeting('Hi '.$notifiable->name.',');

        if ($this->dueToday->isNotEmpty()) {
            $mail->line('**Due today ('.now()->format('d M Y').'):**');
            foreach ($this->dueToday as $task) {
                $mail->line($this->describe($task));
            }
        }

        if ($this->dueTomorrow->isNotEmpty()) {
            $mail->line('**Due tomorrow ('.now()->addDay()->format('d M Y').'):**');
            foreach ($this->dueTomorrow as $task) {
                $mail->line($this->describe($task));
            }
        }

        return $mail
            ->action('Open project', $this->url())
            ->line('You receive this because you own these projects.');
    }

    private function describe(ProjectTask $task): string
    {
        $assignee = $task->assignee ? ' · '.$task->assignee->full_name : '';

        return "• {$task->project->name} — {$task->name} ({$task->progress}%{$assignee})";
    }

    private function url(): string
    {
        $projects = $this->dueToday->concat($this->dueTomorrow)->pluck('project_id')->unique();

        return $projects->count() === 1
            ? route('projects.show', $projects->first())
            : route('projects.index');
    }
}
