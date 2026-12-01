<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\User;
use App\Models\VacuumMotor;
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

        // OFF: excluded from PM schedule
        VacuumMotor::create([
            'motor_no' => 'VAC-OFF',
            'machine_no' => 'MC-04',
            'status' => VacuumMotor::STATUS_OFF,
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
    }

    public function test_motor_swap_pm_completion_and_reinstall_updates_statuses_and_30_week_cycle(): void
    {
        $staff = $this->staff();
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
            'machine_no' => null,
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

        // 2. Valid swap
        $this->actingAs($staff)->post(route('reliability.pm-motor-vacuum.swap', $oldMotor), [
            'removal_date' => $today->toDateString(),
            'replacement_motor_id' => $spareMotor->id,
            'replacement_install_date' => $today->toDateString(),
            'order_number' => 'WO-PM-100',
        ])->assertRedirect(route('reliability.pm-motor-vacuum.show', $oldMotor));

        $oldMotor->refresh();
        $spareMotor->refresh();

        $this->assertSame(VacuumMotor::STATUS_SPARE, $oldMotor->status);
        $this->assertNull($oldMotor->machine_no);

        $this->assertSame(VacuumMotor::STATUS_RUNNING, $spareMotor->status);
        $this->assertSame('MC-10', $spareMotor->machine_no);
        // Spare motor's own 30-week cycle must NOT be reset when swapped in!
        $this->assertSame($spareOriginalNext, $spareMotor->next_pm_date->toDateString());

        $pm = VacuumMotorPm::where('motor_id', $oldMotor->id)->firstOrFail();
        $this->assertSame(VacuumMotorPm::STATUS_IN_PROGRESS, $pm->status);

        // 3. Complete PM in workshop within 14 days of target_pm_date -> FINISH ON TIME
        $this->actingAs($staff)->post(route('reliability.pm-motor-vacuum.pms.complete', [$oldMotor, $pm]), [
            'pm_completed_date' => $today->toDateString(),
            'notes' => 'Bearing & seal OK',
        ])->assertRedirect(route('reliability.pm-motor-vacuum.show', $oldMotor));

        $pm->refresh();
        $this->assertSame(VacuumMotorPm::STATUS_COMPLETED, $pm->status);
        $this->assertSame(VacuumMotor::PM_FINISH_ON_TIME, $pm->pm_result_status);

        // 4. Reinstall after PM to MC-20 on 2026-12-01 -> Next PM Date must be 2027-06-29 (+30 weeks)
        $this->actingAs($staff)->post(route('reliability.pm-motor-vacuum.pms.reinstall', [$oldMotor, $pm]), [
            'reinstall_machine_no' => 'MC-20',
            'reinstall_date' => '2026-12-01',
        ])->assertRedirect(route('reliability.pm-motor-vacuum.show', $oldMotor));

        $oldMotor->refresh();
        $this->assertSame(VacuumMotor::STATUS_RUNNING, $oldMotor->status);
        $this->assertSame('MC-20', $oldMotor->machine_no);
        $this->assertSame('2026-12-01', $oldMotor->last_pm_date->toDateString());
        $this->assertSame('2027-06-29', $oldMotor->next_pm_date->toDateString());

        $this->assertDatabaseHas('vacuum_motor_installations', [
            'motor_id' => $oldMotor->id,
            'machine_no' => 'MC-20',
            'action_type' => 'POST_PM_INSTALL',
        ]);
    }

    public function test_admin_can_import_motors_xlsx_and_non_admin_is_forbidden(): void
    {
        $staff = $this->staff();
        $admin = $this->staff(RoleName::Administrator->value);

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['No. Motor Vacuum', 'No. Mesin', 'Last PM Date', 'Status Motor'],
            ['VAC-101', 'MC-101', '2026-12-01', 'RUNNING'],
            ['VAC-102', 'MC-102', '', 'OFF'],
            ['VAC-103', '', '2026-11-01', 'SPARE'],
        ]);

        $path = tempnam(sys_get_temp_dir(), 'vac_import_') . '.xlsx';
        (new Xlsx($spreadsheet))->save($path);
        $file = new UploadedFile($path, 'motors.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $this->actingAs($staff)->post(route('reliability.pm-motor-vacuum.import'), ['file' => $file])
            ->assertForbidden();

        $this->actingAs($admin)->post(route('reliability.pm-motor-vacuum.import'), ['file' => $file])
            ->assertRedirect(route('reliability.pm-motor-vacuum.index'));

        $vac101 = VacuumMotor::where('motor_no', 'VAC-101')->firstOrFail();
        $this->assertSame('MC-101', $vac101->machine_no);
        $this->assertSame('RUNNING', $vac101->status);
        $this->assertSame('2027-06-29', $vac101->next_pm_date->toDateString());
        $this->assertDatabaseHas('vacuum_motors', [
            'motor_no' => 'VAC-102',
            'status' => 'OFF',
            'next_pm_date' => null,
        ]);
        $this->assertDatabaseHas('vacuum_motors', [
            'motor_no' => 'VAC-103',
            'status' => 'SPARE',
        ]);
    }
}
