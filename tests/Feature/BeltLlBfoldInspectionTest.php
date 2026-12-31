<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\BeltLlBfoldCycle;
use App\Models\BeltLlBfoldCycleMachine;
use App\Models\BeltLlBfoldInspectionItem;
use App\Models\BeltLlBfoldMachine;
use App\Models\Machine;
use App\Models\User;
use App\Services\BeltLlBfoldCycleService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use Tests\TestCase;

class BeltLlBfoldInspectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function user(string $role = RoleName::MaintenanceStaff->value): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function machine(string $machineNo): BeltLlBfoldMachine
    {
        return BeltLlBfoldMachine::query()->create([
            'machine_no' => $machineNo,
            'machine_type' => 'BFOLD',
            'belt_used' => '480H GB',
        ]);
    }

    public function test_dashboard_shows_future_start_date_and_guest_cannot_open_inspections(): void
    {
        $staff = $this->user();
        $guest = $this->user(RoleName::Guest->value);
        $this->travelTo('2026-12-31 10:00:00');

        $this->actingAs($staff)
            ->get(route('reliability.belt-ll-bfold.index'))
            ->assertOk()
            ->assertSee('Siklus inspeksi belum dimulai')
            ->assertSee('04 Jul 2027');

        $this->actingAs($guest)
            ->get(route('reliability.belt-ll-bfold.index'))
            ->assertRedirect(route('login'));
    }

    public function test_first_global_cycle_starts_on_anchor_and_registers_machine_snapshots_once(): void
    {
        $machine = $this->machine('CB-01');
        $cycleService = app(BeltLlBfoldCycleService::class);

        $this->assertNull($cycleService->currentCycle(Carbon::parse('2027-07-03')));

        $cycle = $cycleService->currentCycle(Carbon::parse('2027-07-04'));
        $this->assertSame('2027-07-04', $cycle->start_date->toDateString());
        $this->assertSame('2028-03-11', $cycle->end_date->toDateString());
        $this->assertSame(1, $cycle->cycle_number);
        $this->assertSame(1, $cycle->machines()->count());
        $this->assertSame('OPEN', $cycle->machines()->firstOrFail()->status);
        $this->assertSame('CB-01', $cycle->machines()->firstOrFail()->machine_no);

        $machine->update(['machine_type' => 'Changed after cycle']);
        $this->assertSame('BFOLD', $cycle->machines()->firstOrFail()->machine_type);
        $this->assertSame($cycle->id, $cycleService->currentCycle(Carbon::parse('2027-07-04'))->id);
        $this->assertSame(1, BeltLlBfoldCycleMachine::query()->count());
    }

    public function test_next_cycle_registers_new_snapshot_and_prior_cycle_is_visible_in_history(): void
    {
        $staff = $this->user();
        $this->machine('CB-HIST');
        $cycleService = app(BeltLlBfoldCycleService::class);
        $firstCycle = $cycleService->currentCycle(Carbon::parse('2027-07-04'));
        $firstMachine = $firstCycle->machines()->firstOrFail();
        $firstMachine->update(['status' => BeltLlBfoldCycleMachine::STATUS_FINISHED]);

        $secondCycle = $cycleService->currentCycle(Carbon::parse('2028-03-12'));
        $this->assertSame(2, $secondCycle->cycle_number);
        $this->assertSame('OPEN', $secondCycle->machines()->firstOrFail()->status);
        $this->assertSame(BeltLlBfoldCycleMachine::STATUS_FINISHED, $firstMachine->fresh()->status);
        $this->assertSame(2, BeltLlBfoldCycle::query()->count());

        $this->travelTo('2028-03-12 10:00:00');
        $this->actingAs($staff)
            ->get(route('reliability.belt-ll-bfold.index', ['view' => 'history', 'cycle' => $firstCycle->id]))
            ->assertOk()
            ->assertSee('Siklus #1')
            ->assertSee('CB-HIST')
            ->assertSee('FINISHED');
    }

    public function test_staff_inspection_is_saved_finished_and_available_after_refresh(): void
    {
        $staff = $this->user();
        $this->machine('CB-02');
        $this->travelTo('2027-07-04 10:00:00');
        $cycle = app(BeltLlBfoldCycleService::class)->currentCycle();
        $cycleMachine = $cycle->machines()->firstOrFail();
        $inspection = [];

        foreach ($cycle->inspection_items_snapshot as $item) {
            $value = $item['input_type'] === 'select' ? $item['options'][0] : '12.5';
            $inspection[$item['code']] = ['before' => $value, 'after' => $value];
        }

        $this->actingAs($staff)
            ->post(route('reliability.belt-ll-bfold.action.store', $cycleMachine), [
                'inspection' => $inspection,
                'order_number' => 'WO-1234',
                'action_note' => 'Inspection completed',
            ])
            ->assertRedirect(route('reliability.belt-ll-bfold.action', $cycleMachine));

        $saved = $cycleMachine->fresh();
        $this->assertSame(BeltLlBfoldCycleMachine::STATUS_FINISHED, $saved->status);
        $this->assertSame($staff->id, $saved->inspected_by);
        $this->assertSame($staff->name, $saved->pic_name);
        $this->assertSame('2027-07-04', $saved->inspected_at->toDateString());
        $this->assertSame('WO-1234', $saved->order_number);
        $this->assertSame('12.5', $saved->inspection_data['tension_390h']['before']);

        $this->get(route('reliability.belt-ll-bfold.action', $saved))
            ->assertOk()
            ->assertSee('FINISHED')
            ->assertSee('WO-1234')
            ->assertSee('Inspection completed')
            ->assertSee('12.5');

        $this->actingAs($staff)
            ->post(route('reliability.belt-ll-bfold.action.store', $saved), ['inspection' => $inspection])
            ->assertForbidden();
    }

    public function test_tension_inputs_reject_non_decimal_numeric_notation(): void
    {
        $staff = $this->user();
        $this->machine('CB-INVALID');
        $this->travelTo('2027-07-04 10:00:00');
        $cycle = app(BeltLlBfoldCycleService::class)->currentCycle();
        $cycleMachine = $cycle->machines()->firstOrFail();
        $inspection = [];

        foreach ($cycle->inspection_items_snapshot as $item) {
            $value = $item['input_type'] === 'select' ? $item['options'][0] : '12.5';
            $inspection[$item['code']] = ['before' => $value, 'after' => $value];
        }
        $inspection['tension_390h']['before'] = '1e3';

        $this->actingAs($staff)
            ->from(route('reliability.belt-ll-bfold.action', $cycleMachine))
            ->post(route('reliability.belt-ll-bfold.action.store', $cycleMachine), ['inspection' => $inspection])
            ->assertSessionHasErrors('inspection.tension_390h.before');

        $this->assertSame(BeltLlBfoldCycleMachine::STATUS_OPEN, $cycleMachine->fresh()->status);
    }

    public function test_dashboard_filters_and_excel_export_use_the_same_filtered_cycle_rows(): void
    {
        $staff = $this->user();
        $this->machine('CB-OPEN');
        $this->machine('CB-DONE');
        $this->travelTo('2027-07-04 10:00:00');
        $cycle = app(BeltLlBfoldCycleService::class)->currentCycle();
        $cycle->machines()->where('machine_no', 'CB-DONE')->update(['status' => 'FINISHED']);

        $this->actingAs($staff)
            ->get(route('reliability.belt-ll-bfold.index', ['status' => 'OPEN', 'machine_no' => 'OPEN']))
            ->assertOk()
            ->assertSee('CB-OPEN')
            ->assertDontSee('CB-DONE');

        $response = $this->actingAs($staff)->get(route('reliability.belt-ll-bfold.export', [
            'status' => 'OPEN',
            'machine_no' => 'OPEN',
        ]));
        $response->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $response->headers->get('content-type')
        );

        $path = tempnam(sys_get_temp_dir(), 'belt-bfold-export-');
        try {
            file_put_contents($path, $response->streamedContent());
            $rows = (new Xlsx)->load($path)->getActiveSheet()->toArray(null, true, true, false);
            $this->assertSame('CB-OPEN', $rows[1][2]);
            $this->assertCount(2, $rows);
        } finally {
            if (file_exists($path)) {
                unlink($path);
            }
        }
    }

    public function test_admin_master_data_is_scoped_to_reliability_and_master_changes_do_not_rewrite_cycle_snapshots(): void
    {
        $staff = $this->user();
        $admin = $this->user(RoleName::Administrator->value);
        $sharedMachine = Machine::query()->create([
            'machine_no' => 'CB-ADMIN',
            'machine_type' => 'Shared type',
            'unit' => 'CB',
        ]);

        $this->actingAs($staff)
            ->get(route('reliability.belt-ll-bfold.master-data.index'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('reliability.belt-ll-bfold.master-data.index'))
            ->assertRedirect(route('reliability.master-data.index', ['tab' => 'belt-bfold']));

        $this->actingAs($admin)
            ->get(route('reliability.master-data.index', ['tab' => 'belt-bfold']))
            ->assertOk()
            ->assertSee('E. PM C&B Inspection')
            ->assertSee('Master Database Mesin')
            ->assertSee('Master Item Inspeksi');

        $this->actingAs($admin)
            ->get(route('reliability.master-data.index', ['tab' => 'motors']))
            ->assertOk()
            ->assertSee('Master Database Motor Vacuum')
            ->assertDontSee('Master Database Mesin');

        $this->actingAs($admin)
            ->post(route('reliability.belt-ll-bfold.master-data.machines.store'), [
                'machine_no' => 'CB-ADMIN',
                'machine_type' => 'Local type draft',
                'belt_used' => '390H',
                'tension_unit' => '',
                'tension_390h' => '',
                'tension_1400xpz' => '',
                'tension_480h_gb' => '',
                'tension_480h_ll' => '',
            ])
            ->assertRedirect(route('reliability.master-data.index', ['tab' => 'belt-bfold']));

        $localMachine = BeltLlBfoldMachine::query()->where('machine_no', 'CB-ADMIN')->firstOrFail();
        $this->actingAs($admin)
            ->put(route('reliability.belt-ll-bfold.master-data.machines.update', $localMachine), [
                'machine_no' => 'CB-ADMIN',
                'machine_type' => 'Local type',
                'belt_used' => '390H',
                'tension_unit' => '',
                'tension_390h' => '',
                'tension_1400xpz' => '',
                'tension_480h_gb' => '',
                'tension_480h_ll' => '',
            ])
            ->assertRedirect();

        $this->travelTo('2027-07-04 10:00:00');
        $cycle = app(BeltLlBfoldCycleService::class)->currentCycle();
        $this->assertSame('Local type', $cycle->machines()->firstOrFail()->machine_type);
        $this->assertNull($cycle->machines()->firstOrFail()->tension_390h);
        $localMachine->update(['machine_type' => 'Changed after cycle']);
        $this->assertSame('Local type', $cycle->machines()->firstOrFail()->machine_type);

        $item = BeltLlBfoldInspectionItem::query()->where('code', 'belt_condition')->firstOrFail();
        $oldOptions = $cycle->inspection_items_snapshot[0]['options'];
        $this->actingAs($admin)
            ->put(route('reliability.belt-ll-bfold.master-data.items.update', $item), [
                'code' => $item->code,
                'section' => $item->section,
                'label' => $item->label,
                'input_type' => 'select',
                'options_text' => "NEW OPTION\n",
                'standard' => '',
                'sort_order' => $item->sort_order,
                'is_active' => '1',
            ])
            ->assertRedirect();
        $this->assertSame($oldOptions, $cycle->fresh()->inspection_items_snapshot[0]['options']);

        $this->actingAs($admin)
            ->delete(route('reliability.belt-ll-bfold.master-data.machines.destroy', $localMachine->fresh()))
            ->assertRedirect();
        $this->assertDatabaseHas('machines', ['id' => $sharedMachine->id, 'machine_no' => 'CB-ADMIN']);
        $this->assertDatabaseHas('belt_ll_bfold_cycle_machines', ['machine_no' => 'CB-ADMIN', 'machine_type' => 'Local type']);
    }
}
