<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vacuum_motor_pms', function (Blueprint $table) {
            $table->foreignId('removed_motor_id')
                ->nullable()
                ->after('motor_id')
                ->constrained('vacuum_motors')
                ->nullOnDelete();
        });

        DB::table('vacuum_motor_pms')
            ->whereNull('removed_motor_id')
            ->update(['removed_motor_id' => DB::raw('motor_id')]);
    }

    public function down(): void
    {
        Schema::table('vacuum_motor_pms', function (Blueprint $table) {
            $table->dropConstrainedForeignId('removed_motor_id');
        });
    }
};
