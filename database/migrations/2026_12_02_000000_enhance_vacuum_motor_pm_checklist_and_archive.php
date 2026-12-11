<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vacuum_pm_checklist_items', function (Blueprint $table) {
            if (! Schema::hasColumn('vacuum_pm_checklist_items', 'has_clean')) {
                $table->boolean('has_clean')->default(false)->after('standard');
            }
            if (! Schema::hasColumn('vacuum_pm_checklist_items', 'has_check')) {
                $table->boolean('has_check')->default(false)->after('has_clean');
            }
            if (! Schema::hasColumn('vacuum_pm_checklist_items', 'has_lub')) {
                $table->boolean('has_lub')->default(false)->after('has_check');
            }
            if (! Schema::hasColumn('vacuum_pm_checklist_items', 'has_repl')) {
                $table->boolean('has_repl')->default(false)->after('has_lub');
            }
        });

        Schema::table('vacuum_pm_checklist_results', function (Blueprint $table) {
            if (! Schema::hasColumn('vacuum_pm_checklist_results', 'section_snapshot')) {
                $table->string('section_snapshot', 100)->nullable()->after('checklist_item_id');
            }
            if (! Schema::hasColumn('vacuum_pm_checklist_results', 'item_name_snapshot')) {
                $table->string('item_name_snapshot', 255)->nullable()->after('section_snapshot');
            }
            if (! Schema::hasColumn('vacuum_pm_checklist_results', 'standard_snapshot')) {
                $table->string('standard_snapshot', 255)->nullable()->after('item_name_snapshot');
            }
            if (! Schema::hasColumn('vacuum_pm_checklist_results', 'clean_checked')) {
                $table->boolean('clean_checked')->default(false)->after('is_checked');
            }
            if (! Schema::hasColumn('vacuum_pm_checklist_results', 'check_checked')) {
                $table->boolean('check_checked')->default(false)->after('clean_checked');
            }
            if (! Schema::hasColumn('vacuum_pm_checklist_results', 'lub_checked')) {
                $table->boolean('lub_checked')->default(false)->after('check_checked');
            }
            if (! Schema::hasColumn('vacuum_pm_checklist_results', 'repl_checked')) {
                $table->boolean('repl_checked')->default(false)->after('lub_checked');
            }
            if (! Schema::hasColumn('vacuum_pm_checklist_results', 'archived_at')) {
                $table->timestamp('archived_at')->nullable()->after('notes');
            }
        });

        Schema::table('vacuum_motor_pms', function (Blueprint $table) {
            if (! Schema::hasColumn('vacuum_motor_pms', 'checklist_comment')) {
                $table->text('checklist_comment')->nullable()->after('notes');
            }
            if (! Schema::hasColumn('vacuum_motor_pms', 'pressure_before_mbar')) {
                $table->string('pressure_before_mbar', 50)->nullable()->after('checklist_comment');
            }
            if (! Schema::hasColumn('vacuum_motor_pms', 'pressure_after_mbar')) {
                $table->string('pressure_after_mbar', 50)->nullable()->after('pressure_before_mbar');
            }
            if (! Schema::hasColumn('vacuum_motor_pms', 'motor_rotation_ok')) {
                $table->string('motor_rotation_ok', 50)->nullable()->after('pressure_after_mbar');
            }
        });

        Schema::table('vacuum_pm_part_usages', function (Blueprint $table) {
            if (! Schema::hasColumn('vacuum_pm_part_usages', 'part_code')) {
                $table->string('part_code', 50)->nullable()->after('part_id');
            }
        });

        if (! Schema::hasTable('vacuum_pm_checklist_archives')) {
            Schema::create('vacuum_pm_checklist_archives', function (Blueprint $table) {
                $table->id();
                $table->foreignId('pm_record_id')->constrained('vacuum_motor_pms')->cascadeOnDelete();
                $table->foreignId('motor_id')->constrained('vacuum_motors')->cascadeOnDelete();
                $table->string('motor_no', 50);
                $table->string('order_number', 100);
                $table->date('pm_date')->nullable();
                $table->json('checklist_snapshot');
                $table->timestamp('archived_at');
                $table->timestamp('purged_at')->nullable();
                $table->foreignId('archived_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('vacuum_pm_checklist_archives');

        Schema::table('vacuum_pm_part_usages', function (Blueprint $table) {
            $table->dropColumn('part_code');
        });

        Schema::table('vacuum_motor_pms', function (Blueprint $table) {
            $table->dropColumn(['checklist_comment', 'pressure_before_mbar', 'pressure_after_mbar', 'motor_rotation_ok']);
        });

        Schema::table('vacuum_pm_checklist_results', function (Blueprint $table) {
            $table->dropColumn([
                'section_snapshot',
                'item_name_snapshot',
                'standard_snapshot',
                'clean_checked',
                'check_checked',
                'lub_checked',
                'repl_checked',
                'archived_at',
            ]);
        });

        Schema::table('vacuum_pm_checklist_items', function (Blueprint $table) {
            $table->dropColumn(['has_clean', 'has_check', 'has_lub', 'has_repl']);
        });
    }
};
