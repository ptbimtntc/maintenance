<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('belt_ll_bfold_machines', function (Blueprint $table) {
            $table->id();
            $table->string('machine_no', 50)->unique();
            $table->string('machine_type', 50);
            $table->string('belt_used', 50)->nullable();
            $table->string('tension_unit', 20)->nullable();
            $table->decimal('tension_390h', 12, 3)->nullable();
            $table->decimal('tension_1400xpz', 12, 3)->nullable();
            $table->decimal('tension_480h_gb', 12, 3)->nullable();
            $table->decimal('tension_480h_ll', 12, 3)->nullable();
            $table->timestamps();
        });

        Schema::create('belt_ll_bfold_inspection_items', function (Blueprint $table) {
            $table->id();
            $table->string('code', 60)->unique();
            $table->string('section', 100);
            $table->string('label', 255);
            $table->string('input_type', 20);
            $table->json('options')->nullable();
            $table->text('standard')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('belt_ll_bfold_cycles', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('cycle_number')->unique();
            $table->date('start_date')->unique();
            $table->date('end_date');
            $table->json('inspection_items_snapshot');
            $table->timestamps();
        });

        Schema::create('belt_ll_bfold_cycle_machines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cycle_id')->constrained('belt_ll_bfold_cycles')->cascadeOnDelete();
            $table->string('machine_no', 50);
            $table->string('machine_type', 50);
            $table->string('belt_used', 50)->nullable();
            $table->string('tension_unit', 20)->nullable();
            $table->decimal('tension_390h', 12, 3)->nullable();
            $table->decimal('tension_1400xpz', 12, 3)->nullable();
            $table->decimal('tension_480h_gb', 12, 3)->nullable();
            $table->decimal('tension_480h_ll', 12, 3)->nullable();
            $table->string('status', 20)->default('OPEN')->index();
            $table->foreignId('inspected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('pic_name', 150)->nullable();
            $table->date('inspected_at')->nullable();
            $table->string('order_number', 100)->nullable();
            $table->text('action_note')->nullable();
            $table->json('inspection_data')->nullable();
            $table->timestamps();

            $table->unique(['cycle_id', 'machine_no']);
            $table->index(['cycle_id', 'status', 'machine_no']);
        });

        if (Schema::hasTable('machines')) {
            $now = now();
            DB::table('machines')
                ->where('unit', 'CB')
                ->orderBy('id')
                ->chunk(200, function ($machines) use ($now) {
                    $rows = $machines->map(fn ($machine) => [
                        'machine_no' => $machine->machine_no,
                        'machine_type' => $machine->machine_type,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ])->all();

                    if ($rows !== []) {
                        DB::table('belt_ll_bfold_machines')->insertOrIgnore($rows);
                    }
                });
        }

        $now = now();
        DB::table('belt_ll_bfold_inspection_items')->insert([
            [
                'code' => 'belt_condition',
                'section' => 'Kondisi Belt',
                'label' => 'Kondisi Belt',
                'input_type' => 'select',
                'options' => json_encode([
                    'OK (ALL)',
                    'NOT OK (BELT 390H)',
                    'NOT OK (BELT 1400XPZ)',
                    'NOT OK (BELT 480H GB)',
                    'NOT OK (BELT 480H LL)',
                ]),
                'standard' => null,
                'sort_order' => 10,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'tension_390h',
                'section' => 'Tension Belt',
                'label' => 'Tension 390H',
                'input_type' => 'number',
                'options' => null,
                'standard' => null,
                'sort_order' => 20,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'tension_1400xpz',
                'section' => 'Tension Belt',
                'label' => 'Tension 1400XPZ',
                'input_type' => 'number',
                'options' => null,
                'standard' => null,
                'sort_order' => 30,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'tension_480h_gb',
                'section' => 'Tension Belt',
                'label' => 'Tension 480H GB',
                'input_type' => 'number',
                'options' => null,
                'standard' => null,
                'sort_order' => 40,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'tension_480h_ll',
                'section' => 'Tension Belt',
                'label' => 'Tension 480H LL',
                'input_type' => 'number',
                'options' => null,
                'standard' => null,
                'sort_order' => 50,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'pulley_condition',
                'section' => 'Kondisi Timing Pulley',
                'label' => 'Kondisi Timing Pulley',
                'input_type' => 'select',
                'options' => json_encode([
                    'OK (ALL)',
                    'NOT OK (T.PULLEY MAINSHAFT KECIL)',
                    'NOT OK (T.PULLEY ADJUSTER GB)',
                    'NOT OK (T.PULLEY ADJUSTER LL)',
                    'NOT OK (T.PULLEY GEARBOX BESAR)',
                    'NOT OK (T.PULLEY GEARBOX KECIL)',
                ]),
                'standard' => null,
                'sort_order' => 60,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'bearing_condition',
                'section' => 'Kondisi Bearing Adjuster',
                'label' => 'Kondisi Bearing Adjuster',
                'input_type' => 'select',
                'options' => json_encode([
                    'OK (ALL)',
                    'NOT OK (BEARING ADJUSTER GB)',
                    'NOT OK (BEARING ADJUSTER LL)',
                ]),
                'standard' => null,
                'sort_order' => 70,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('belt_ll_bfold_cycle_machines');
        Schema::dropIfExists('belt_ll_bfold_cycles');
        Schema::dropIfExists('belt_ll_bfold_inspection_items');
        Schema::dropIfExists('belt_ll_bfold_machines');
    }
};
