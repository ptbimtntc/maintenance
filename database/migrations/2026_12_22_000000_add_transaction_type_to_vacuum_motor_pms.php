<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vacuum_motor_pms', function (Blueprint $table) {
            $table->string('transaction_type', 20)
                ->default('PM')
                ->after('status')
                ->index();
        });
    }

    public function down(): void
    {
        Schema::table('vacuum_motor_pms', function (Blueprint $table) {
            $table->dropIndex(['transaction_type']);
            $table->dropColumn('transaction_type');
        });
    }
};
