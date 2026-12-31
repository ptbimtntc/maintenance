<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('app:send-expiration-notifications')->daily();

// Every Monday morning, so supervisors start the week with a summary of
// their team's certificate/training/skill-gap status instead of only
// finding out via the daily per-item in-app notifications above.
Schedule::command('app:send-weekly-supervisor-digest')->weeklyOn(1, '07:00');

// On the 1st of the month, once the prior month's data has fully settled -
// a single cross-module workbook (Training + Overtime + Certificates) for
// whoever holds "View reports", rather than each module's own export.
Schedule::command('app:send-combined-report')->monthlyOn(1, '07:30');

// Project owners get one email per morning listing their unfinished tasks
// due tomorrow (H-1) and today (H).
Schedule::command('app:send-project-due-reminders')->dailyAt('07:00');

Schedule::command('app:prepare-belt-ll-bfold-cycle')->dailyAt('00:05');
