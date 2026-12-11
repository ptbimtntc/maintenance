<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('project_tasks', function (Blueprint $table) {
            // The end_date each reminder was sent for, so a reminder goes out once per
            // due date and again if the task is rescheduled.
            $table->date('due_tomorrow_notified_for')->nullable()->after('notes');
            $table->date('due_today_notified_for')->nullable()->after('due_tomorrow_notified_for');
        });
    }

    public function down(): void
    {
        Schema::table('project_tasks', function (Blueprint $table) {
            $table->dropColumn(['due_tomorrow_notified_for', 'due_today_notified_for']);
        });
    }
};
