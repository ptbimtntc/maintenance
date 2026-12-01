<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vacuum_motors', function (Blueprint $table) {
            $table->id();
            $table->string('motor_no', 50)->unique();
            $table->string('machine_no', 50)->nullable()->index();
            $table->string('status', 20)->default('RUNNING')->index();
            $table->date('last_pm_date')->nullable();
            $table->date('next_pm_date')->nullable()->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('vacuum_motor_pms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('motor_id')->constrained('vacuum_motors')->cascadeOnDelete();
            $table->string('origin_machine_no', 50)->nullable();
            $table->foreignId('replacement_motor_id')->nullable()->constrained('vacuum_motors')->nullOnDelete();
            $table->string('order_number', 100)->index();
            $table->date('removal_date')->nullable();
            $table->date('replacement_install_date')->nullable();
            $table->date('target_pm_date')->nullable();
            $table->date('pm_completed_date')->nullable();
            $table->date('reinstall_date')->nullable();
            $table->string('reinstall_machine_no', 50)->nullable();
            $table->string('pm_result_status', 30)->nullable();
            $table->string('status', 30)->default('IN_PROGRESS')->index();
            $table->foreignId('technician_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('technician_name', 150)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('vacuum_motor_installations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('motor_id')->constrained('vacuum_motors')->cascadeOnDelete();
            $table->string('machine_no', 50)->index();
            $table->date('installed_at');
            $table->date('removed_at')->nullable();
            $table->string('order_number', 100)->nullable();
            $table->foreignId('replaced_by_motor_id')->nullable()->constrained('vacuum_motors')->nullOnDelete();
            $table->foreignId('pm_record_id')->nullable()->constrained('vacuum_motor_pms')->nullOnDelete();
            $table->string('action_type', 30)->default('INITIAL');
            $table->foreignId('performed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('vacuum_pm_checklist_items', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->nullable();
            $table->string('section', 100)->nullable();
            $table->string('item_name', 255);
            $table->string('standard', 255)->nullable();
            $table->boolean('requires_input')->default(false);
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('vacuum_pm_checklist_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pm_record_id')->constrained('vacuum_motor_pms')->cascadeOnDelete();
            $table->foreignId('checklist_item_id')->constrained('vacuum_pm_checklist_items')->cascadeOnDelete();
            $table->boolean('is_checked')->default(false);
            $table->text('inspection_result')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('vacuum_parts', function (Blueprint $table) {
            $table->id();
            $table->string('part_code', 50)->nullable()->unique();
            $table->string('part_name', 255);
            $table->string('unit', 30)->nullable();
            $table->decimal('unit_price', 15, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('vacuum_pm_part_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pm_record_id')->constrained('vacuum_motor_pms')->cascadeOnDelete();
            $table->foreignId('part_id')->nullable()->constrained('vacuum_parts')->nullOnDelete();
            $table->string('part_name', 255);
            $table->decimal('quantity', 12, 2);
            $table->decimal('unit_price', 15, 2);
            $table->decimal('subtotal', 15, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vacuum_pm_part_usages');
        Schema::dropIfExists('vacuum_parts');
        Schema::dropIfExists('vacuum_pm_checklist_results');
        Schema::dropIfExists('vacuum_pm_checklist_items');
        Schema::dropIfExists('vacuum_motor_installations');
        Schema::dropIfExists('vacuum_motor_pms');
        Schema::dropIfExists('vacuum_motors');
    }
};
