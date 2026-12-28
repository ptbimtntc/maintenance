<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\User;
use App\Models\VacuumMotor;
use App\Models\VacuumMotorInstallation;
use App\Models\VacuumMotorPm;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class PmMotorVacuumTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function staff(string $role = RoleName::MaintenanceStaff->value): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    public function test_reliability_menu_and_dashboard_accessible_for_staff_and_blocked_for_guest(): void
    {
        $staff = $this->staff();
        $guest = $this->staff(RoleName::Guest->value);

        $this->actingAs($guest)
            ->get(route('reliability.pm-motor-vacuum.index'))
            ->assertRedirect(route('login'));

        $response = $this->actingAs($staff)->get(route('reliability.pm-motor-vacuum.index'));
        $response->assertOk();
        $response->assertSee('Reliability');
        $response->assertSee('PM MOTOR VACUUM');
        $response->assertSee('Total Motor');
    }

    public function test_staff_can_use_pm_but_only_admin_can_access_master_data_and_exports(): void
    {
        $staff = $this->staff();
        $admin = $this->staff(RoleName::Administrator->value);

        $this->actingAs($staff)->get(route('reliability.pm-motor-vacuum.index'))->assertOk();
        $this->actingAs($staff)->get(route('reliability.master-data.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('reliability.master-data.checklist.export'))->assertForbidden();
        $this->actingAs($staff)->get(route('reliability.master-data.parts.export'))->assertForbidden();

        $masterDataPage = $this->actingAs($admin)->get(route('reliability.master-data.index'));
        $masterDataPage->assertOk()
            ->assertSee('A. Master Database Motor Vacuum')
            ->assertSee('B. Master Checklist PM')
            ->assertSee('C. Master Part & Harga')
            ->assertSee('D. Pengaturan Retensi Checklist');
        $this->assertSame(
            2,
            substr_count($masterDataPage->getContent(), 'href="'.route('reliability.master-data.index').'"')
        );
        $this->assertContains(
            \App\Enums\SidebarMenu::PmMotorVacuumMasterData,
            \App\Support\MenuAccess::visibleMenus($admin)
        );
        $this->assertNotContains(
            \App\Enums\SidebarMenu::PmMotorVacuumMasterData,
            \App\Support\MenuAccess::visibleMenus($staff)
        );
        $this->actingAs($admin)->get(route('reliability.master-data.checklist.export'))->assertOk();
        $this->actingAs($admin)->get(route('reliability.master-data.parts.export'))->assertOk();
    }

    public function test_admin_motor_master_crud_syncs_pm_table_and_preserves_history(): void
    {
        $staff = $this->staff();
        $admin = $this->staff(RoleName::Administrator->value);

        $this->actingAs($staff)
            ->get(route('reliability.master-data.index', ['tab' => 'motors']))
            ->assertForbidden();

        $this->actingAs($admin)->post(route('reliability.master-data.motors.store'), [
            'motor_no' => '268G',
            'machine_no' => '9534',
            'status' => 'RUNNING',
            'last_pm_date' => '2026-12-01',
            'next_pm_date' => '2027-06-29',
        ])->assertRedirect();

        $motor = VacuumMotor::where('motor_no', '268G')->firstOrFail();
        $motorRow = $motor->fresh();
        $this->assertSame('268G', $motorRow->motor_no);
        $this->assertSame('9534', $motorRow->machine_no);
        $this->assertSame('RUNNING', $motorRow->status);
        $this->assertSame('2026-12-01', $motorRow->last_pm_date->toDateString());
        $this->assertSame('2027-06-29', $motorRow->next_pm_date->toDateString());

        $this->actingAs($admin)->put(route('reliability.master-data.motors.update', $motor), [
            'motor_no' => '268G-NEW',
            'machine_no' => '9535',
            'status' => 'RUNNING',
            'last_pm_date' => '2026-12-08',
            'next_pm_date' => '2027-07-06',
        ])->assertRedirect();

        $motor->refresh();
        $this->assertSame('268G-NEW', $motor->motor_no);
        $this->assertSame('9535', $motor->machine_no);

        $pmResponse = $this->actingAs($staff)->get(route('reliability.pm-motor-vacuum.index'));
        $pmResponse->assertOk();
        $pmResponse->assertSee('268G-NEW');
        $pmResponse->assertSee('9535');

        $motorWithoutHistory = VacuumMotor::create([
            'motor_no' => 'DELETE-ME',
            'machine_no' => null,
            'status' => 'OFF',
        ]);
        $this->actingAs($admin)
            ->delete(route('reliability.master-data.motors.destroy', $motorWithoutHistory))
            ->assertRedirect();
        $this->assertDatabaseMissing('vacuum_motors', ['id' => $motorWithoutHistory->id]);

        $motorWithHistory = VacuumMotor::create([
            'motor_no' => 'KEEP-HISTORY',
            'machine_no' => '9536',
            'status' => 'RUNNING',
        ]);
        VacuumMotorPm::create([
            'motor_id' => $motorWithHistory->id,
            'removed_motor_id' => $motorWithHistory->id,
            'origin_machine_no' => '9536',
            'order_number' => '12345678',
            'status' => VacuumMotorPm::STATUS_COMPLETED,
        ]);

        $this->actingAs($admin)
            ->delete(route('reliability.master-data.motors.destroy', $motorWithHistory))
            ->assertSessionHasErrors('motor');
        $this->assertDatabaseHas('vacuum_motors', ['motor_no' => 'KEEP-HISTORY']);
    }

    public function test_admin_master_checklist_menu_and_crud(): void
    {
        $staff = $this->staff();
        $admin = $this->staff(RoleName::Administrator->value);

        $this->actingAs($staff)
            ->get(route('reliability.master-data.checklist-page'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('reliability.master-data.checklist-page'))
            ->assertOk()
            ->assertSee('Master Checklist PM');

        $this->actingAs($admin)->post(route('reliability.master-data.checklist.store'), [
            'section' => 'Motor',
            'item_name' => 'Check bearing',
            'standard' => 'No abnormal noise',
            'has_check' => '1',
        ])->assertRedirect();

        $item = \App\Models\VacuumPmChecklistItem::where('item_name', 'Check bearing')->firstOrFail();

        $this->actingAs($admin)->put(route('reliability.master-data.checklist.update', $item), [
            'section' => 'Motor',
            'item_name' => 'Check bearing and seal',
            'standard' => 'No leak',
            'has_check' => '1',
            'sort_order' => 99,
        ])->assertRedirect();

        $item->refresh();
        $this->assertSame('Check bearing and seal', $item->item_name);

        $this->actingAs($admin)
            ->delete(route('reliability.master-data.checklist.destroy', $item))
            ->assertRedirect();

        $this->assertDatabaseMissing('vacuum_pm_checklist_items', ['id' => $item->id]);
    }

    public function test_pm_cycle_30_weeks_and_status_calculations(): void
    {
        $staff = $this->staff();
        $today = now()->startOfDay();

        // HOLD: next PM is 20 days away (> 14 days)
        $holdLast = $today->copy()->addDays(20)->subWeeks(30);
        VacuumMotor::create([
            'motor_no' => 'VAC-HOLD',
            'machine_no' => 'MC-01',
            'status' => VacuumMotor::STATUS_RUNNING,
            'last_pm_date' => $holdLast->toDateString(),
            'next_pm_date' => VacuumMotor::calculateNextPmDate($holdLast)->toDateString(),
        ]);

        // OPEN: next PM is 5 days away (within 14 days before)
        $openLast = $today->copy()->addDays(5)->subWeeks(30);
        VacuumMotor::create([
            'motor_no' => 'VAC-OPEN',
            'machine_no' => 'MC-02',
            'status' => VacuumMotor::STATUS_RUNNING,
            'last_pm_date' => $openLast->toDateString(),
            'next_pm_date' => VacuumMotor::calculateNextPmDate($openLast)->toDateString(),
        ]);

        // MISS: next PM was 15 days ago (> 14 days after)
        $missLast = $today->copy()->subDays(15)->subWeeks(30);
        VacuumMotor::create([
            'motor_no' => 'VAC-MISS',
            'machine_no' => 'MC-03',
            'status' => VacuumMotor::STATUS_RUNNING,
            'last_pm_date' => $missLast->toDateString(),
            'next_pm_date' => VacuumMotor::calculateNextPmDate($missLast)->toDateString(),
        ]);

        // Another MISS: 30 days late; it must appear before the 15-day MISS.
        $oldMissLast = $today->copy()->subDays(30)->subWeeks(30);
        VacuumMotor::create([
            'motor_no' => 'VAC-MISS-OLD',
            'machine_no' => 'MC-05',
            'status' => VacuumMotor::STATUS_RUNNING,
            'last_pm_date' => $oldMissLast->toDateString(),
            'next_pm_date' => VacuumMotor::calculateNextPmDate($oldMissLast)->toDateString(),
        ]);

        // OFF: excluded from PM schedule
        VacuumMotor::create([
            'motor_no' => 'VAC-OFF',
            'machine_no' => 'MC-04',
            'status' => VacuumMotor::STATUS_OFF,
            'last_pm_date' => null,
            'next_pm_date' => null,
        ]);

        VacuumMotor::create([
            'motor_no' => 'VAC-SPARE',
            'machine_no' => null,
            'status' => VacuumMotor::STATUS_SPARE,
            'last_pm_date' => null,
            'next_pm_date' => null,
        ]);

        $this->assertSame(VacuumMotor::PM_HOLD, VacuumMotor::where('motor_no', 'VAC-HOLD')->first()->pmStatus($today));
        $this->assertSame(VacuumMotor::PM_OPEN, VacuumMotor::where('motor_no', 'VAC-OPEN')->first()->pmStatus($today));
        $this->assertSame(VacuumMotor::PM_MISS, VacuumMotor::where('motor_no', 'VAC-MISS')->first()->pmStatus($today));
        $this->assertNull(VacuumMotor::where('motor_no', 'VAC-OFF')->first()->pmStatus($today));

        $res = $this->actingAs($staff)->get(route('reliability.pm-motor-vacuum.index'));
        $res->assertOk();
        $res->assertSee('VAC-OPEN');
        $res->assertSee('VAC-HOLD');
        $res->assertSee('VAC-MISS');
        $res->assertSee('VAC-OFF');
        $res->assertDontSee('placeholder="VAC-');

        $ordered = $res->viewData('motors')->pluck('motor_no')->all();
        $this->assertSame('VAC-MISS-OLD', $ordered[0]);
        $this->assertSame('VAC-MISS', $ordered[1]);
        $this->assertSame('VAC-OPEN', $ordered[2]);
        $this->assertSame('VAC-HOLD', $ordered[3]);
        $this->assertSame('VAC-OFF', $ordered[4]);
        $this->assertSame('VAC-SPARE', $ordered[5]);
    }

    public function test_cancel_pm_swap_restores_motors_installation_and_schedule(): void
    {
        $staff = $this->staff();
        $today = now()->startOfDay();
        $oldLast = $today->copy()->subWeeks(31);
        $oldMotor = VacuumMotor::create([
            'motor_no' => 'VAC-CANCEL-OLD',
            'machine_no' => 'MC-CANCEL',
            'status' => VacuumMotor::STATUS_RUNNING,
            'last_pm_date' => $oldLast->toDateString(),
            'next_pm_date' => $today->copy()->subDays(7)->toDateString(),
        ]);
        VacuumMotorInstallation::create([
            'motor_id' => $oldMotor->id,
            'machine_no' => 'MC-CANCEL',
            'installed_at' => $oldLast->toDateString(),
            'action_type' => VacuumMotorInstallation::ACTION_INITIAL,
        ]);

        $spareLast = $today->copy()->subWeeks(8);
        $spareMotor = VacuumMotor::create([
            'motor_no' => 'VAC-CANCEL-SPARE',
            'machine_no' => 'SPARE 1',
            'status' => VacuumMotor::STATUS_SPARE,
            'last_pm_date' => $spareLast->toDateString(),
            'next_pm_date' => VacuumMotor::calculateNextPmDate($spareLast)->toDateString(),
        ]);

        $this->actingAs($staff)->post(route('reliability.pm-motor-vacuum.swap', $oldMotor), [
            'transaction_type' => VacuumMotorPm::TRANSACTION_PM,
            'removal_date' => $today->toDateString(),
            'replacement_motor_id' => $spareMotor->id,
            'replacement_install_date' => $today->toDateString(),
            'order_number' => '12345678',
        ])->assertRedirect(route('reliability.pm-motor-vacuum.show', $oldMotor));

        $pm = VacuumMotorPm::query()
            ->where('removed_motor_id', $oldMotor->id)
            ->where('motor_id', $spareMotor->id)
            ->firstOrFail();
        $this->assertSame(VacuumMotorPm::STATUS_IN_PROGRESS, $pm->status);

        $detail = $this->actingAs($staff)
            ->get(route('reliability.pm-motor-vacuum.show', $oldMotor));
        $detail->assertOk()->assertSee('Cancel PM');

        $this->actingAs($staff)
            ->post(route('reliability.pm-motor-vacuum.pms.cancel', [$oldMotor, $pm]))
            ->assertRedirect(route('reliability.pm-motor-vacuum.show', $oldMotor));

        $oldMotor->refresh();
        $spareMotor->refresh();
        $this->assertSame(VacuumMotor::STATUS_RUNNING, $oldMotor->status);
        $this->assertSame('MC-CANCEL', $oldMotor->machine_no);
        $this->assertSame($oldLast->toDateString(), $oldMotor->last_pm_date->toDateString());
        $this->assertSame($today->copy()->subDays(7)->toDateString(), $oldMotor->next_pm_date->toDateString());

        $this->assertSame(VacuumMotor::STATUS_SPARE, $spareMotor->status);
        $this->assertSame('SPARE 1', $spareMotor->machine_no);
        $this->assertSame($spareLast->toDateString(), $spareMotor->last_pm_date->toDateString());
        $this->assertSame(VacuumMotor::calculateNextPmDate($spareLast)->toDateString(), $spareMotor->next_pm_date->toDateString());

        $this->assertDatabaseMissing('vacuum_motor_pms', ['id' => $pm->id]);
    }

    public function test_cancel_emergency_replacement_restores_hold_motor_and_spare(): void
    {
        $staff = $this->staff();
        $today = now()->startOfDay();
        $holdLast = $today->copy()->addDays(20)->subWeeks(30);
        $holdMotor = VacuumMotor::create([
            'motor_no' => 'VAC-CANCEL-HOLD',
            'machine_no' => 'MC-CANCEL-HOLD',
            'status' => VacuumMotor::STATUS_RUNNING,
            'last_pm_date' => $holdLast->toDateString(),
            'next_pm_date' => VacuumMotor::calculateNextPmDate($holdLast)->toDateString(),
        ]);
        $spareLast = $today->copy()->subWeeks(9);
        $spareMotor = VacuumMotor::create([
            'motor_no' => 'VAC-CANCEL-HOLD-SPARE',
            'machine_no' => 'SPARE 2',
            'status' => VacuumMotor::STATUS_SPARE,
            'last_pm_date' => $spareLast->toDateString(),
            'next_pm_date' => VacuumMotor::calculateNextPmDate($spareLast)->toDateString(),
        ]);

        $this->actingAs($staff)->post(route('reliability.pm-motor-vacuum.swap', $holdMotor), [
            'transaction_type' => VacuumMotorPm::TRANSACTION_EMERGENCY,
            'removal_date' => $today->toDateString(),
            'replacement_motor_id' => $spareMotor->id,
            'replacement_install_date' => $today->toDateString(),
            'order_number' => '1234567890',
        ])->assertRedirect(route('reliability.pm-motor-vacuum.show', $holdMotor));

        $pm = VacuumMotorPm::query()
            ->where('removed_motor_id', $holdMotor->id)
            ->where('motor_id', $spareMotor->id)
            ->firstOrFail();

        $detail = $this->actingAs($staff)
            ->get(route('reliability.pm-motor-vacuum.show', $holdMotor));
        $detail->assertOk()->assertSee('Cancel PM');

        $this->actingAs($staff)
            ->post(route('reliability.pm-motor-vacuum.pms.cancel', [$holdMotor, $pm]))
            ->assertRedirect(route('reliability.pm-motor-vacuum.show', $holdMotor));

        $holdMotor->refresh();
        $spareMotor->refresh();
        $this->assertSame(VacuumMotor::STATUS_RUNNING, $holdMotor->status);
        $this->assertSame('MC-CANCEL-HOLD', $holdMotor->machine_no);
        $this->assertSame($holdLast->toDateString(), $holdMotor->last_pm_date->toDateString());
        $this->assertSame(VacuumMotor::calculateNextPmDate($holdLast)->toDateString(), $holdMotor->next_pm_date->toDateString());
        $this->assertSame(VacuumMotor::PM_HOLD, $holdMotor->pmStatus($today));

        $this->assertSame(VacuumMotor::STATUS_SPARE, $spareMotor->status);
        $this->assertSame('SPARE 2', $spareMotor->machine_no);
        $this->assertSame($spareLast->toDateString(), $spareMotor->last_pm_date->toDateString());
        $this->assertSame(VacuumMotor::calculateNextPmDate($spareLast)->toDateString(), $spareMotor->next_pm_date->toDateString());
        $this->assertDatabaseMissing('vacuum_motor_pms', ['id' => $pm->id]);
    }

    public function test_motor_swap_pm_completion_and_reinstall_updates_statuses_and_30_week_cycle(): void
    {
        $staff = $this->staff();
        $this->seed(\Database\Seeders\VacuumPmChecklistSeeder::class);
        $today = now()->startOfDay();

        $oldLast = $today->copy()->addDays(3)->subWeeks(30);
        $oldMotor = VacuumMotor::create([
            'motor_no' => 'VAC-001',
            'machine_no' => 'MC-10',
            'status' => VacuumMotor::STATUS_RUNNING,
            'last_pm_date' => $oldLast->toDateString(),
            'next_pm_date' => VacuumMotor::calculateNextPmDate($oldLast)->toDateString(),
        ]);

        $spareLast = $today->copy()->subWeeks(10);
        $spareOriginalNext = VacuumMotor::calculateNextPmDate($spareLast)->toDateString();
        $spareMotor = VacuumMotor::create([
            'motor_no' => 'VAC-SPARE-01',
            'machine_no' => 'SPARE 1',
            'status' => VacuumMotor::STATUS_SPARE,
            'last_pm_date' => $spareLast->toDateString(),
            'next_pm_date' => $spareOriginalNext,
        ]);

        // 1. Order number is required
        $this->actingAs($staff)->post(route('reliability.pm-motor-vacuum.swap', $oldMotor), [
            'removal_date' => $today->toDateString(),
            'replacement_motor_id' => $spareMotor->id,
            'replacement_install_date' => $today->toDateString(),
            'order_number' => '',
        ])->assertSessionHasErrors('order_number');

        $this->actingAs($staff)->post(route('reliability.pm-motor-vacuum.swap', $oldMotor), [
            'removal_date' => $today->toDateString(),
            'replacement_motor_id' => $spareMotor->id,
            'replacement_install_date' => $today->toDateString(),
            'order_number' => '1234ABC',
        ])->assertSessionHasErrors('order_number');

        $this->actingAs($staff)->post(route('reliability.pm-motor-vacuum.swap', $oldMotor), [
            'removal_date' => $today->toDateString(),
            'replacement_motor_id' => $spareMotor->id,
            'replacement_install_date' => $today->toDateString(),
            'order_number' => '1234567',
        ])->assertSessionHasErrors('order_number');

        // 2. Valid swap
        $this->actingAs($staff)->post(route('reliability.pm-motor-vacuum.swap', $oldMotor), [
            'removal_date' => $today->toDateString(),
            'replacement_motor_id' => $spareMotor->id,
            'replacement_install_date' => $today->toDateString(),
            'order_number' => '10010010',
        ])->assertRedirect(route('reliability.pm-motor-vacuum.show', $oldMotor));

        $oldMotor->refresh();
        $spareMotor->refresh();

        $this->assertSame(VacuumMotor::STATUS_SPARE, $oldMotor->status);
        $this->assertSame('SPARE 1', $oldMotor->machine_no);
        $this->assertNull($oldMotor->last_pm_date);
        $this->assertNull($oldMotor->next_pm_date);

        $this->assertSame(VacuumMotor::STATUS_RUNNING, $spareMotor->status);
        $this->assertSame('MC-10', $spareMotor->machine_no);
        // Spare motor's own 30-week cycle must NOT be reset when swapped in!
        $this->assertSame($spareOriginalNext, $spareMotor->next_pm_date->toDateString());

        $pm = VacuumMotorPm::where('motor_id', $spareMotor->id)
            ->where('removed_motor_id', $oldMotor->id)
            ->firstOrFail();
        $this->assertSame(VacuumMotorPm::STATUS_IN_PROGRESS, $pm->status);

        $checklistPage = $this->actingAs($staff)
            ->get(route('reliability.pm-motor-vacuum.show', $oldMotor));
        $checklistPage->assertOk()
            ->assertSee('peer absolute inset-0 z-10 m-0 h-6 w-6 cursor-pointer opacity-0', false)
            ->assertSee('peer-checked:bg-success-600', false);
        $lastChecklistItem = \App\Models\VacuumPmChecklistItem::query()->orderByDesc('sort_order')->firstOrFail();
        $checklistPage->assertSee('checklist['.$lastChecklistItem->id.']', false);

        $checklistPayload = [];
        foreach (\App\Models\VacuumPmChecklistItem::query()->orderBy('sort_order')->get() as $item) {
            $checklistPayload[$item->id] = [
                'clean_checked' => $item->has_clean ? '1' : null,
                'check_checked' => ($item->has_check || (! $item->has_clean && ! $item->has_lub && ! $item->has_repl)) ? '1' : null,
                'lub_checked' => $item->has_lub ? '1' : null,
                'repl_checked' => $item->has_repl ? '1' : null,
            ];
        }

        // 3. Complete PM in workshop within 14 days of target_pm_date -> OPEN
        $this->actingAs($staff)->post(route('reliability.pm-motor-vacuum.pms.complete', [$oldMotor, $pm]), [
            'pm_completed_date' => $today->toDateString(),
            'notes' => 'Bearing & seal OK',
            'checklist' => $checklistPayload,
        ])->assertRedirect(route('reliability.pm-motor-vacuum.show', $oldMotor));

        $pm->refresh();
        $this->assertSame(VacuumMotorPm::STATUS_COMPLETED, $pm->status);
        $this->assertSame(VacuumMotor::PM_OPEN, $pm->pm_result_status);

        // 4. The spare is the installed PM motor and receives the 30-week cycle.
        $spareMotor->refresh();
        $this->assertSame(VacuumMotor::STATUS_RUNNING, $spareMotor->status);
        $this->assertSame('MC-10', $spareMotor->machine_no);
        $this->assertSame($today->toDateString(), $spareMotor->last_pm_date->toDateString());
        $this->assertSame(VacuumMotor::calculateNextPmDate($today)->toDateString(), $spareMotor->next_pm_date->toDateString());

        $oldMotor->refresh();
        $this->assertSame(VacuumMotor::STATUS_SPARE, $oldMotor->status);
        $this->assertSame('SPARE 1', $oldMotor->machine_no);
        $this->assertNull($oldMotor->last_pm_date);
        $this->assertNull($oldMotor->next_pm_date);
    }

    public function test_motor_swap_can_be_reversed_without_losing_motor_identity(): void
    {
        $staff = $this->staff();
        $today = now()->startOfDay();

        $motorALast = $today->copy()->subWeeks(30)->subDays(15);
        $motorA = VacuumMotor::create([
            'motor_no' => 'A-268G',
            'machine_no' => 'MC-10',
            'status' => VacuumMotor::STATUS_RUNNING,
            'last_pm_date' => $motorALast->toDateString(),
            'next_pm_date' => VacuumMotor::calculateNextPmDate($motorALast)->toDateString(),
        ]);

        $motorB = VacuumMotor::create([
            'motor_no' => 'B-344G',
            'machine_no' => 'SPARE 1',
            'status' => VacuumMotor::STATUS_SPARE,
            'last_pm_date' => null,
            'next_pm_date' => null,
        ]);

        $this->actingAs($staff)->post(route('reliability.pm-motor-vacuum.swap', $motorA), [
            'removal_date' => $today->toDateString(),
            'replacement_motor_id' => $motorB->id,
            'replacement_install_date' => $today->toDateString(),
            'order_number' => '12345671',
        ]);

        $motorA->refresh();
        $motorB->refresh();
        $this->assertSame(VacuumMotor::STATUS_SPARE, $motorA->status);
        $this->assertSame('SPARE 1', $motorA->machine_no);
        $this->assertNull($motorA->last_pm_date);
        $this->assertNull($motorA->next_pm_date);
        $this->assertSame(VacuumMotor::STATUS_RUNNING, $motorB->status);
        $this->assertSame('MC-10', $motorB->machine_no);

        $pm = VacuumMotorPm::where('motor_id', $motorB->id)->firstOrFail();
        $pm->update([
            'status' => VacuumMotorPm::STATUS_COMPLETED,
            'pm_completed_date' => $today->toDateString(),
            'pm_result_status' => VacuumMotor::PM_OPEN,
        ]);

        $motorB->refresh();
        $this->assertSame($today->toDateString(), $motorB->last_pm_date->toDateString());
        $missDate = $today->copy()->subDays(15);
        $motorB->update([
            'last_pm_date' => $missDate->copy()->subWeeks(30)->toDateString(),
            'next_pm_date' => $missDate->toDateString(),
        ]);

        $reverseDate = $today->copy()->addDay();
        $reverseResponse = $this->actingAs($staff)->post(route('reliability.pm-motor-vacuum.swap', $motorB), [
            'removal_date' => $reverseDate->toDateString(),
            'replacement_motor_id' => $motorA->id,
            'replacement_install_date' => $reverseDate->toDateString(),
            'order_number' => '12345672',
        ]);
        $reverseResponse->assertSessionHasNoErrors();

        $motorA->refresh();
        $motorB->refresh();
        $this->assertSame(VacuumMotor::STATUS_RUNNING, $motorA->status);
        $this->assertSame('MC-10', $motorA->machine_no);
        $this->assertSame($reverseDate->toDateString(), $motorA->last_pm_date->toDateString());
        $this->assertSame(VacuumMotor::calculateNextPmDate($reverseDate)->toDateString(), $motorA->next_pm_date->toDateString());
        $this->assertSame(VacuumMotor::STATUS_SPARE, $motorB->status);
        $this->assertSame('SPARE 1', $motorB->machine_no);
        $this->assertNull($motorB->last_pm_date);
        $this->assertNull($motorB->next_pm_date);

        $this->assertDatabaseHas('vacuum_motor_pms', [
            'motor_id' => $motorB->id,
            'removed_motor_id' => $motorA->id,
            'order_number' => '12345671',
        ]);
        $this->assertDatabaseHas('vacuum_motor_pms', [
            'motor_id' => $motorA->id,
            'removed_motor_id' => $motorB->id,
            'order_number' => '12345672',
        ]);
    }

    private function motorMasterXlsx(array $rows): UploadedFile
    {
        $sheet = new Spreadsheet;
        $sheet->getActiveSheet()->fromArray($rows);
        $path = tempnam(sys_get_temp_dir(), 'motor-master-').'.xlsx';
        (new Xlsx($sheet))->save($path);

        return new UploadedFile($path, 'motor-master.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }

    public function test_admin_can_export_all_master_motors(): void
    {
        $admin = $this->staff(RoleName::Administrator->value);
        $staff = $this->staff();

        VacuumMotor::create([
            'motor_no' => '268G',
            'machine_no' => '9534',
            'status' => VacuumMotor::STATUS_RUNNING,
            'last_pm_date' => '2026-12-01',
            'next_pm_date' => '2027-06-29',
        ]);

        $this->actingAs($staff)
            ->get(route('reliability.master-data.motors.export'))
            ->assertForbidden();

        $response = $this->actingAs($admin)
            ->get(route('reliability.master-data.motors.export'));
        $response->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $response->headers->get('content-type')
        );
    }

    public function test_motor_master_import_requires_preview_and_confirm_preserves_history(): void
    {
        $admin = $this->staff(RoleName::Administrator->value);
        $today = now()->startOfDay();
        $motor = VacuumMotor::create([
            'motor_no' => '268G',
            'machine_no' => '9534',
            'status' => VacuumMotor::STATUS_RUNNING,
            'last_pm_date' => '2026-12-01',
            'next_pm_date' => '2027-06-29',
        ]);
        VacuumMotorPm::create([
            'motor_id' => $motor->id,
            'removed_motor_id' => $motor->id,
            'origin_machine_no' => '9534',
            'replacement_motor_id' => $motor->id,
            'order_number' => '20261222',
            'removal_date' => $today->toDateString(),
            'status' => VacuumMotorPm::STATUS_COMPLETED,
            'transaction_type' => VacuumMotorPm::TRANSACTION_PM,
        ]);

        $file = $this->motorMasterXlsx([
            ['No. Motor Vacuum', 'Lokasi Pemasangan', 'Status Motor', 'Last PM Date', 'Next PM Date'],
            ['268G', '9534', 'RUNNING', '2026-12-08', '2027-07-06'],
            ['344G', 'SPARE 1', 'SPARE', '', ''],
        ]);

        $preview = $this->actingAs($admin)->post(
            route('reliability.master-data.motors.import.preview'),
            ['file' => $file]
        );
        $preview->assertRedirect(route('reliability.master-data.index', ['tab' => 'motors']));

        $motor->refresh();
        $this->assertSame('2026-12-01', $motor->last_pm_date->toDateString());
        $this->assertSame(1, VacuumMotorPm::where('motor_id', $motor->id)->count());

        $page = $this->actingAs($admin)->get(route('reliability.master-data.index', ['tab' => 'motors']));
        $page->assertOk()
            ->assertSee('Preview Import Motor Vacuum')
            ->assertSee('268G')
            ->assertSee('344G');

        $this->actingAs($admin)
            ->post(route('reliability.master-data.motors.import.confirm'))
            ->assertRedirect(route('reliability.master-data.index', ['tab' => 'motors']));

        $motor->refresh();
        $this->assertSame('2026-12-08', $motor->last_pm_date->toDateString());
        $this->assertSame('2027-07-06', $motor->next_pm_date->toDateString());
        $this->assertDatabaseHas('vacuum_motors', [
            'motor_no' => '344G',
            'machine_no' => 'SPARE 1',
            'status' => VacuumMotor::STATUS_SPARE,
        ]);
        $this->assertSame(1, VacuumMotorPm::where('motor_id', $motor->id)->count());
    }

    public function test_motor_master_import_rejects_duplicate_and_invalid_rows(): void
    {
        $admin = $this->staff(RoleName::Administrator->value);
        $file = $this->motorMasterXlsx([
            ['No. Motor Vacuum', 'Lokasi Pemasangan', 'Status Motor', 'Last PM Date', 'Next PM Date'],
            ['268G', '9534', 'RUNNING', '', ''],
            ['268G', '9535', 'RUNNING', '', ''],
        ]);

        $response = $this->actingAs($admin)->post(
            route('reliability.master-data.motors.import.preview'),
            ['file' => $file]
        );
        $response->assertRedirect(route('reliability.master-data.index', ['tab' => 'motors']));

        $this->actingAs($admin)
            ->get(route('reliability.master-data.index', ['tab' => 'motors']))
            ->assertSee('Duplikat No. Motor Vacuum');

        $this->actingAs($admin)
            ->post(route('reliability.master-data.motors.import.confirm'))
            ->assertSessionHasErrors('file');

        $this->assertSame(0, VacuumMotor::count());
    }

    public function test_motor_import_route_is_removed_from_pm_motor_vacuum(): void
    {
        $admin = $this->staff(RoleName::Administrator->value);

        $this->actingAs($admin)
            ->get(route('reliability.pm-motor-vacuum.index'))
            ->assertOk()
            ->assertDontSee('Import Motor XLSX');
    }

    public function test_seeders_import_exact_268_motors_checklist_and_parts(): void
    {
        $this->seed(\Database\Seeders\VacuumMotorSeeder::class);
        $this->seed(\Database\Seeders\VacuumPmChecklistSeeder::class);
        $this->seed(\Database\Seeders\VacuumPartSeeder::class);

        $this->assertSame(268, VacuumMotor::count());
        $this->assertSame(214, VacuumMotor::where('status', VacuumMotor::STATUS_RUNNING)->count());
        $this->assertSame(49, VacuumMotor::where('status', VacuumMotor::STATUS_OFF)->count());
        $this->assertSame(5, VacuumMotor::where('status', VacuumMotor::STATUS_SPARE)->count());

        $this->assertSame(21, \App\Models\VacuumPmChecklistItem::count());
        $this->assertSame(69, \App\Models\VacuumPart::count());
    }

    public function test_checklist_validation_snapshot_part_cost_and_retention_archive_restore(): void
    {
        $this->seed(\Database\Seeders\VacuumPmChecklistSeeder::class);
        $this->seed(\Database\Seeders\VacuumPartSeeder::class);

        $staff = $this->staff();
        $admin = $this->staff(RoleName::Administrator->value);
        $today = now()->startOfDay();

        $oldLast = $today->copy()->addDays(2)->subWeeks(30);
        $motor = VacuumMotor::create([
            'motor_no' => '268G',
            'machine_no' => '9534',
            'status' => VacuumMotor::STATUS_RUNNING,
            'last_pm_date' => $oldLast->toDateString(),
            'next_pm_date' => VacuumMotor::calculateNextPmDate($oldLast)->toDateString(),
        ]);

        $spare = VacuumMotor::create([
            'motor_no' => '344G',
            'machine_no' => 'Spare 1',
            'status' => VacuumMotor::STATUS_SPARE,
        ]);

        // Swap using Spare 1 (which has machine_no = 'Spare 1')
        $this->actingAs($staff)->post(route('reliability.pm-motor-vacuum.swap', $motor), [
            'removal_date' => $today->toDateString(),
            'replacement_motor_id' => $spare->id,
            'replacement_install_date' => $today->toDateString(),
            'order_number' => '20269999',
        ])->assertRedirect(route('reliability.pm-motor-vacuum.show', $motor));

        $pm = VacuumMotorPm::where('motor_id', $spare->id)
            ->where('removed_motor_id', $motor->id)
            ->firstOrFail();

        // Checklist incomplete must be rejected
        $this->actingAs($staff)->post(route('reliability.pm-motor-vacuum.pms.complete', [$motor, $pm]), [
            'pm_completed_date' => $today->toDateString(),
            'checklist' => [],
        ])->assertSessionHasErrors('checklist');

        // Fill all 21 checklist items + 1 part replacement
        $items = \App\Models\VacuumPmChecklistItem::orderBy('sort_order')->get();
        $remarks = 'Remarks saved for cycle 20269999';
        $checklistPayload = [];
        foreach ($items as $item) {
            $checklistPayload[$item->id] = [
                'clean_checked' => $item->has_clean ? '1' : null,
                'check_checked' => ($item->has_check || (! $item->has_clean && ! $item->has_lub && ! $item->has_repl)) ? '1' : null,
                'lub_checked' => $item->has_lub ? '1' : null,
                'repl_checked' => $item->has_repl ? '1' : null,
                'notes' => $item->is($items->first()) ? $remarks : 'OK',
            ];
        }

        $oilFilter = \App\Models\VacuumPart::where('part_code', '2875612')->firstOrFail(); // Unit price 7.80
        $originalPrice = (float) $oilFilter->unit_price;

        $this->actingAs($staff)->post(route('reliability.pm-motor-vacuum.pms.complete', [$motor, $pm]), [
            'pm_completed_date' => $today->toDateString(),
            'checklist_comment' => 'All checked',
            'pressure_before_mbar' => '15',
            'pressure_after_mbar' => '2',
            'motor_rotation_ok' => 'OK (Tidak Terbalik)',
            'checklist' => $checklistPayload,
            'parts' => [
                ['part_id' => $oilFilter->id, 'quantity' => 2],
            ],
        ])->assertRedirect(route('reliability.pm-motor-vacuum.show', $motor));

        $pm->refresh();
        $this->assertSame(21, $pm->checklistResults()->count());
        $firstItem = $items->first();
        $this->assertSame(
            $remarks,
            $pm->checklistResults()->where('checklist_item_id', $firstItem->id)->firstOrFail()->notes
        );
        $this->actingAs($staff)
            ->get(route('reliability.pm-motor-vacuum.show', $motor))
            ->assertOk()
            ->assertSee('Remarks', false)
            ->assertSee('Remarks saved for cycle 20269999');
        $this->assertEquals(round(2 * $originalPrice, 2), $pm->totalCost());

        // Update Master Part price and Master Checklist item -> historical snapshot MUST NOT change!
        $this->actingAs($admin)->put(route('reliability.master-data.parts.update', $oilFilter), [
            'part_code' => $oilFilter->part_code,
            'part_name' => $oilFilter->part_name,
            'unit_price' => 999.99,
        ])->assertRedirect();

        $this->actingAs($admin)->put(route('reliability.master-data.checklist.update', $firstItem), [
            'section' => $firstItem->section,
            'item_name' => 'Renamed Item',
            'standard' => 'New Standard',
            'sort_order' => $firstItem->sort_order,
        ])->assertRedirect();

        $pm->refresh();
        $this->assertEquals(round(2 * $originalPrice, 2), $pm->totalCost());
        $this->assertSame($firstItem->item_name, $pm->checklistResults()->where('checklist_item_id', $firstItem->id)->first()->item_name_snapshot);

        // Retention: change to 30 days, age the checklist result to 40 days ago, archive -> purge -> restore!
        $this->actingAs($admin)->put(route('reliability.master-data.retention.update'), [
            'retention_days' => 30,
        ])->assertRedirect();
        $this->assertSame(30, VacuumMotorPm::checklistRetentionDays());

        \App\Models\VacuumPmChecklistResult::where('pm_record_id', $pm->id)->update([
            'created_at' => now()->subDays(40),
        ]);

        $this->actingAs($admin)->post(route('reliability.master-data.retention.archive'))->assertRedirect();
        $this->assertDatabaseHas('vacuum_pm_checklist_archives', ['pm_record_id' => $pm->id]);

        $this->actingAs($admin)->post(route('reliability.master-data.retention.purge'))->assertRedirect();
        $this->assertSame(0, \App\Models\VacuumPmChecklistResult::where('pm_record_id', $pm->id)->count());

        $archive = \App\Models\VacuumPmChecklistArchive::where('pm_record_id', $pm->id)->firstOrFail();
        $this->actingAs($admin)->post(route('reliability.master-data.retention.restore', $archive))->assertRedirect();
        $this->assertSame(21, \App\Models\VacuumPmChecklistResult::where('pm_record_id', $pm->id)->count());
    }

    public function test_checklist_remarks_and_multiple_parts_survive_refresh_and_keep_cycle_separate(): void
    {
        $this->seed(\Database\Seeders\VacuumPmChecklistSeeder::class);
        $this->seed(\Database\Seeders\VacuumPartSeeder::class);

        $staff = $this->staff();
        $today = now()->startOfDay();
        $oldMotor = VacuumMotor::create([
            'motor_no' => '268G-HISTORY',
            'machine_no' => '9534',
            'status' => VacuumMotor::STATUS_RUNNING,
            'last_pm_date' => $today->copy()->subWeeks(31)->toDateString(),
            'next_pm_date' => $today->copy()->subDays(7)->toDateString(),
        ]);
        $spareMotor = VacuumMotor::create([
            'motor_no' => '344G-HISTORY',
            'machine_no' => 'SPARE 1',
            'status' => VacuumMotor::STATUS_SPARE,
        ]);

        $previousPm = VacuumMotorPm::create([
            'motor_id' => $spareMotor->id,
            'removed_motor_id' => $oldMotor->id,
            'origin_machine_no' => '9534',
            'replacement_motor_id' => $spareMotor->id,
            'order_number' => '20261222',
            'removal_date' => $today->copy()->subWeeks(30)->toDateString(),
            'pm_completed_date' => $today->copy()->subWeeks(30)->toDateString(),
            'reinstall_date' => $today->copy()->subWeeks(30)->toDateString(),
            'reinstall_machine_no' => '9534',
            'status' => VacuumMotorPm::STATUS_COMPLETED,
            'pm_result_status' => VacuumMotor::PM_OPEN,
            'transaction_type' => VacuumMotorPm::TRANSACTION_PM,
        ]);

        $previousItem = \App\Models\VacuumPmChecklistItem::query()->firstOrFail();
        \App\Models\VacuumPmChecklistResult::create([
            'pm_record_id' => $previousPm->id,
            'checklist_item_id' => $previousItem->id,
            'item_name_snapshot' => $previousItem->item_name,
            'section_snapshot' => $previousItem->section,
            'standard_snapshot' => $previousItem->standard,
            'is_checked' => true,
            'check_checked' => true,
            'notes' => 'Previous cycle remark',
        ]);

        $currentPm = VacuumMotorPm::create([
            'motor_id' => $spareMotor->id,
            'removed_motor_id' => $oldMotor->id,
            'origin_machine_no' => '9534',
            'replacement_motor_id' => $spareMotor->id,
            'order_number' => '20261223',
            'removal_date' => $today->toDateString(),
            'replacement_install_date' => $today->toDateString(),
            'reinstall_date' => $today->toDateString(),
            'reinstall_machine_no' => '9534',
            'target_pm_date' => $oldMotor->next_pm_date,
            'status' => VacuumMotorPm::STATUS_IN_PROGRESS,
            'transaction_type' => VacuumMotorPm::TRANSACTION_PM,
        ]);

        $checklistPayload = [];
        $remarksByItem = [];
        foreach (\App\Models\VacuumPmChecklistItem::query()->where('is_active', true)->get() as $item) {
            $remark = $item->is(\App\Models\VacuumPmChecklistItem::query()->first()) ? 'Current cycle remark A' : null;
            $remarksByItem[$item->id] = $remark;
            $checklistPayload[$item->id] = [
                'clean_checked' => $item->has_clean ? '1' : null,
                'check_checked' => ($item->has_check || (! $item->has_clean && ! $item->has_lub && ! $item->has_repl)) ? '1' : null,
                'lub_checked' => $item->has_lub ? '1' : null,
                'repl_checked' => $item->has_repl ? '1' : null,
                'notes' => $remark,
            ];
        }

        $parts = \App\Models\VacuumPart::query()->orderBy('id')->take(2)->get();
        $this->assertSame(2, $parts->count());
        $partPayload = [];
        foreach ($parts as $index => $part) {
            $partPayload[] = [
                'part_id' => $part->id,
                'quantity' => $index === 0 ? '2' : '3',
            ];
        }

        $this->actingAs($staff)
            ->post(route('reliability.pm-motor-vacuum.pms.complete', [$oldMotor, $currentPm]), [
                'pm_completed_date' => $today->toDateString(),
                'checklist_comment' => 'Current cycle comment',
                'pressure_before_mbar' => '20',
                'pressure_after_mbar' => '3',
                'motor_rotation_ok' => 'OK (Tidak Terbalik)',
                'checklist' => $checklistPayload,
                'parts' => $partPayload,
            ])
            ->assertRedirect(route('reliability.pm-motor-vacuum.show', $oldMotor));

        $currentPm->refresh();
        $this->assertSame(VacuumMotorPm::STATUS_COMPLETED, $currentPm->status);
        $this->assertSame(21, $currentPm->checklistResults()->count());
        $this->assertSame(2, $currentPm->partUsages()->count());

        $firstItem = \App\Models\VacuumPmChecklistItem::query()->firstOrFail();
        $this->assertSame(
            'Current cycle remark A',
            $currentPm->checklistResults()->where('checklist_item_id', $firstItem->id)->value('notes')
        );
        $this->assertSame(
            'Previous cycle remark',
            $previousPm->checklistResults()->where('checklist_item_id', $firstItem->id)->value('notes')
        );

        foreach ($parts as $index => $part) {
            $usage = $currentPm->partUsages()->where('part_id', $part->id)->firstOrFail();
            $this->assertEquals($index === 0 ? 2 : 3, (float) $usage->quantity);
            $this->assertEquals(round((float) $usage->quantity * (float) $part->unit_price, 2), (float) $usage->subtotal);
        }

        $detail = $this->actingAs($staff)
            ->get(route('reliability.pm-motor-vacuum.show', $oldMotor));
        $detail->assertOk()
            ->assertSee('Current cycle remark A')
            ->assertSee('Previous cycle remark')
            ->assertSee($parts->first()->part_name)
            ->assertSee($parts->last()->part_name);
    }

    public function test_complete_pm_skips_stale_checklist_item_ids(): void
    {
        $this->seed(\Database\Seeders\VacuumPmChecklistSeeder::class);
        $staff = $this->staff();
        $today = now()->startOfDay();

        $oldMotor = VacuumMotor::create([
            'motor_no' => '268G-STALE',
            'machine_no' => '9534',
            'status' => VacuumMotor::STATUS_RUNNING,
            'last_pm_date' => $today->copy()->subWeeks(31)->toDateString(),
            'next_pm_date' => $today->copy()->subDays(7)->toDateString(),
        ]);
        $spareMotor = VacuumMotor::create([
            'motor_no' => '344G-STALE',
            'machine_no' => 'SPARE 1',
            'status' => VacuumMotor::STATUS_SPARE,
        ]);
        $pm = VacuumMotorPm::create([
            'motor_id' => $spareMotor->id,
            'removed_motor_id' => $oldMotor->id,
            'origin_machine_no' => '9534',
            'replacement_motor_id' => $spareMotor->id,
            'order_number' => '20261223',
            'removal_date' => $today->toDateString(),
            'replacement_install_date' => $today->toDateString(),
            'reinstall_date' => $today->toDateString(),
            'reinstall_machine_no' => '9534',
            'target_pm_date' => $oldMotor->next_pm_date,
            'status' => VacuumMotorPm::STATUS_IN_PROGRESS,
            'transaction_type' => VacuumMotorPm::TRANSACTION_PM,
        ]);

        $checklistPayload = [];
        foreach (\App\Models\VacuumPmChecklistItem::query()->where('is_active', true)->get() as $item) {
            $checklistPayload[$item->id] = [
                'clean_checked' => $item->has_clean ? '1' : null,
                'check_checked' => ($item->has_check || (! $item->has_clean && ! $item->has_lub && ! $item->has_repl)) ? '1' : null,
                'lub_checked' => $item->has_lub ? '1' : null,
                'repl_checked' => $item->has_repl ? '1' : null,
            ];
        }
        $checklistPayload[999999] = [
            'check_checked' => '1',
            'notes' => 'Stale checklist item',
        ];

        $this->actingAs($staff)
            ->post(route('reliability.pm-motor-vacuum.pms.complete', [$oldMotor, $pm]), [
                'pm_completed_date' => $today->toDateString(),
                'checklist' => $checklistPayload,
            ])
            ->assertRedirect(route('reliability.pm-motor-vacuum.show', $oldMotor));

        $pm->refresh();
        $this->assertSame(VacuumMotorPm::STATUS_COMPLETED, $pm->status);
        $this->assertDatabaseMissing('vacuum_pm_checklist_results', [
            'pm_record_id' => $pm->id,
            'checklist_item_id' => 999999,
        ]);
    }

    public function test_hold_motor_can_use_emergency_replacement_without_opening_pm_window(): void
    {
        $this->seed(\Database\Seeders\VacuumPmChecklistSeeder::class);
        $this->seed(\Database\Seeders\VacuumPartSeeder::class);
        $staff = $this->staff();
        $today = now()->startOfDay();

        $holdLast = $today->copy()->addDays(20)->subWeeks(30);
        $holdMotor = VacuumMotor::create([
            'motor_no' => 'VAC-HOLD-EMERGENCY',
            'machine_no' => 'MC-EMERGENCY',
            'status' => VacuumMotor::STATUS_RUNNING,
            'last_pm_date' => $holdLast->toDateString(),
            'next_pm_date' => VacuumMotor::calculateNextPmDate($holdLast)->toDateString(),
        ]);

        $spareMotor = VacuumMotor::create([
            'motor_no' => 'VAC-SPARE-EMERGENCY',
            'machine_no' => 'SPARE 1',
            'status' => VacuumMotor::STATUS_SPARE,
            'last_pm_date' => $today->copy()->subWeeks(8)->toDateString(),
            'next_pm_date' => VacuumMotor::calculateNextPmDate($today->copy()->subWeeks(8))->toDateString(),
        ]);

        $this->assertSame(VacuumMotor::PM_HOLD, $holdMotor->pmStatus($today));

        $detail = $this->actingAs($staff)
            ->get(route('reliability.pm-motor-vacuum.show', $holdMotor));
        $detail->assertOk()
            ->assertSee('Emergency Motor Replacement')
            ->assertDontSee('Simpan Pertukaran &amp; Mulai PM', false);

        $this->actingAs($staff)->post(route('reliability.pm-motor-vacuum.swap', $holdMotor), [
            'transaction_type' => VacuumMotorPm::TRANSACTION_EMERGENCY,
            'removal_date' => $today->toDateString(),
            'replacement_motor_id' => $spareMotor->id,
            'replacement_install_date' => $today->toDateString(),
            'order_number' => '12345678901',
            'notes' => 'Emergency motor failure',
        ])->assertSessionHasErrors('order_number');

        $this->actingAs($staff)->post(route('reliability.pm-motor-vacuum.swap', $holdMotor), [
            'transaction_type' => VacuumMotorPm::TRANSACTION_EMERGENCY,
            'removal_date' => $today->toDateString(),
            'replacement_motor_id' => $spareMotor->id,
            'replacement_install_date' => $today->toDateString(),
            'order_number' => '1234567890',
            'notes' => 'Emergency motor failure',
        ])->assertRedirect(route('reliability.pm-motor-vacuum.show', $holdMotor));

        $holdMotor->refresh();
        $spareMotor->refresh();

        $this->assertSame(VacuumMotor::STATUS_SPARE, $holdMotor->status);
        $this->assertSame('SPARE 1', $holdMotor->machine_no);
        $this->assertNull($holdMotor->last_pm_date);
        $this->assertNull($holdMotor->next_pm_date);

        $this->assertSame(VacuumMotor::STATUS_RUNNING, $spareMotor->status);
        $this->assertSame('MC-EMERGENCY', $spareMotor->machine_no);
        $this->assertSame($today->toDateString(), $spareMotor->last_pm_date->toDateString());
        $this->assertSame(
            VacuumMotor::calculateNextPmDate($today)->toDateString(),
            $spareMotor->next_pm_date->toDateString()
        );

        $transaction = VacuumMotorPm::query()
            ->where('removed_motor_id', $holdMotor->id)
            ->where('motor_id', $spareMotor->id)
            ->firstOrFail();
        $this->assertSame(VacuumMotorPm::TRANSACTION_EMERGENCY, $transaction->transaction_type);
        $this->assertSame(VacuumMotorPm::STATUS_IN_PROGRESS, $transaction->status);
        $this->assertSame(VacuumMotor::PM_HOLD, $transaction->pm_result_status);
        $this->assertSame('1234567890', $transaction->order_number);

        $checklistPayload = [];
        foreach (\App\Models\VacuumPmChecklistItem::query()->where('is_active', true)->get() as $item) {
            $checklistPayload[$item->id] = [
                'clean_checked' => $item->has_clean ? '1' : null,
                'check_checked' => ($item->has_check || (! $item->has_clean && ! $item->has_lub && ! $item->has_repl)) ? '1' : null,
                'lub_checked' => $item->has_lub ? '1' : null,
                'repl_checked' => $item->has_repl ? '1' : null,
                'notes' => $item->is(\App\Models\VacuumPmChecklistItem::query()->first()) ? 'Emergency cycle remark' : null,
            ];
        }
        $emergencyParts = \App\Models\VacuumPart::query()->orderBy('id')->take(2)->get();
        $partPayload = $emergencyParts->values()->map(fn ($part, $index) => [
            'part_id' => $part->id,
            'quantity' => $index === 0 ? '2' : '3',
        ])->all();

        $this->actingAs($staff)
            ->post(route('reliability.pm-motor-vacuum.pms.complete', [$holdMotor, $transaction]), [
                'pm_completed_date' => $today->toDateString(),
                'checklist_comment' => 'Emergency completed in workshop',
                'pressure_before_mbar' => '18',
                'pressure_after_mbar' => '3',
                'motor_rotation_ok' => 'OK (Tidak Terbalik)',
                'checklist' => $checklistPayload,
                'parts' => $partPayload,
            ])
            ->assertRedirect(route('reliability.pm-motor-vacuum.show', $holdMotor));

        $transaction->refresh();
        $spareMotor->refresh();
        $this->assertSame(VacuumMotorPm::STATUS_COMPLETED, $transaction->status);
        $this->assertSame(VacuumMotor::PM_HOLD, $transaction->pm_result_status);
        $this->assertSame(21, $transaction->checklistResults()->count());
        $this->assertSame(2, $transaction->partUsages()->count());
        $this->assertSame($today->toDateString(), $spareMotor->last_pm_date->toDateString());
        $this->assertSame(
            VacuumMotor::calculateNextPmDate($today)->toDateString(),
            $spareMotor->next_pm_date->toDateString()
        );

        $firstItem = \App\Models\VacuumPmChecklistItem::query()->firstOrFail();
        $this->assertSame(
            'Emergency cycle remark',
            $transaction->checklistResults()->where('checklist_item_id', $firstItem->id)->value('notes')
        );

        $detail = $this->actingAs($staff)
            ->get(route('reliability.pm-motor-vacuum.show', $holdMotor));
        $detail->assertOk()
            ->assertSee('Emergency cycle remark')
            ->assertSee($emergencyParts->first()->part_name)
            ->assertSee($emergencyParts->last()->part_name);

        $this->assertDatabaseHas('vacuum_motor_installations', [
            'motor_id' => $holdMotor->id,
            'pm_record_id' => $transaction->id,
            'action_type' => \App\Models\VacuumMotorInstallation::ACTION_EMERGENCY_REMOVAL,
        ]);
        $this->assertDatabaseHas('vacuum_motor_installations', [
            'motor_id' => $spareMotor->id,
            'pm_record_id' => $transaction->id,
            'action_type' => \App\Models\VacuumMotorInstallation::ACTION_EMERGENCY_INSTALL,
        ]);

        $history = $this->actingAs($staff)
            ->get(route('reliability.pm-motor-vacuum.history'));
        $history->assertOk()
            ->assertSee('Emergency')
            ->assertSee('1234567890');
    }
}
