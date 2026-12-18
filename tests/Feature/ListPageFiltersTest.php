<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\AuditLog;
use App\Models\Certificate;
use App\Models\Department;
use App\Models\Employee;
use App\Models\MaintenanceTeam;
use App\Models\TrainingProgram;
use App\Models\TrainingRecord;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The extra filters added to the list pages: every page still renders with all
 * of them set, and a sample of them really narrows the list.
 */
class ListPageFiltersTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->admin = User::factory()->create();
        $this->admin->assignRole(RoleName::Administrator->value);
    }

    public function test_every_list_page_renders_with_its_new_filters_set(): void
    {
        $ids = [1, 2];
        $dates = ['date_from' => '2026-01-01', 'date_until' => '2026-12-31'];
        $org = ['business_unit_id' => $ids, 'department_id' => $ids, 'maintenance_area_id' => $ids,
            'maintenance_team_id' => $ids, 'position_id' => $ids, 'shift_id' => $ids, 'supervisor_id' => $ids];

        $pages = [
            ['organization-chart.index', $org + ['applied' => 1, 'view' => 'chart']],
            ['organization-chart.index', $org + ['applied' => 1, 'view' => 'gallery']],
            ['skill-matrix.index', $org + ['search' => 'x']],
            ['competency-gap-analysis.index', $org + ['search' => 'x', 'gap_status' => ['gap', 'meets']]],
            ['training.records.index', $dates + ['training_program_id' => $ids, 'training_category_id' => $ids, 'maintenance_team_id' => $ids]],
            ['training.programs.index', ['search' => 'x', 'training_type_id' => $ids, 'training_provider_id' => $ids, 'delivery' => ['internal']]],
            ['training.calendar', ['view' => 'list', 'training_program_id' => $ids, 'training_category_id' => $ids, 'location_id' => $ids, 'trainer' => 'x']],
            ['training.calendar', ['view' => 'grid', 'training_program_id' => $ids, 'location_id' => $ids, 'trainer' => 'x']],
            ['certificates.index', ['maintenance_team_id' => $ids, 'department_id' => $ids, 'expiry_from' => '2026-01-01', 'expiry_until' => '2027-01-01']],
            ['certificates.recertification', ['window' => 'all', 'department_id' => $ids]],
            ['development-plans.index', ['employee_search' => 'x', 'development_action' => ['coaching'], 'mentor_employee_id' => $ids, 'maintenance_team_id' => $ids]],
            ['overtime.index', $dates + ['employee_search' => 'x', 'status' => ['locked']]],
            ['job-descriptions.index', ['search' => 'x', 'department_id' => $ids]],
            ['reports.assessment-history', $dates + ['skill_id' => $ids, 'assessed_by' => $ids]],
            ['admin.users.index', ['password_state' => ['changed'], 'employee_link' => ['linked']]],
            ['audit-logs.index', $dates + ['user_id' => $ids]],
        ];

        foreach ($pages as [$route, $query]) {
            $this->actingAs($this->admin)->get(route($route, $query))->assertOk();
        }
    }

    public function test_certificates_can_be_filtered_by_team_and_expiry_date(): void
    {
        $team = MaintenanceTeam::factory()->create();
        $inTeam = Employee::factory()->create(['maintenance_team_id' => $team->id]);
        $match = Certificate::factory()->create(['employee_id' => $inTeam->id, 'expiry_date' => '2027-03-10']);
        Certificate::factory()->create(['employee_id' => $inTeam->id, 'expiry_date' => '2029-01-01']);
        Certificate::factory()->create(['expiry_date' => '2027-03-10']);

        $this->actingAs($this->admin)
            ->get(route('certificates.index', ['maintenance_team_id' => [$team->id], 'expiry_from' => '2027-01-01', 'expiry_until' => '2027-12-31']))
            ->assertOk()
            ->assertViewHas('certificates', fn ($certificates) => $certificates->pluck('id')->all() === [$match->id]);
    }

    public function test_training_records_can_be_filtered_by_program_and_date(): void
    {
        $program = TrainingProgram::factory()->create();
        $match = TrainingRecord::factory()->create(['training_program_id' => $program->id, 'training_date' => '2026-05-05']);
        TrainingRecord::factory()->create(['training_program_id' => $program->id, 'training_date' => '2025-05-05']);
        TrainingRecord::factory()->create(['training_date' => '2026-05-05']);

        $this->actingAs($this->admin)
            ->get(route('training.records.index', ['training_program_id' => [$program->id], 'date_from' => '2026-01-01']))
            ->assertOk()
            ->assertViewHas('records', fn ($records) => $records->pluck('id')->all() === [$match->id]);
    }

    public function test_training_programs_can_be_filtered_by_delivery_and_search(): void
    {
        $internal = TrainingProgram::factory()->create(['title' => 'Hydraulics Basics', 'is_internal' => true]);
        TrainingProgram::factory()->create(['title' => 'Hydraulics Advanced', 'is_internal' => false]);
        TrainingProgram::factory()->create(['title' => 'Welding', 'is_internal' => true]);

        $this->actingAs($this->admin)
            ->get(route('training.programs.index', ['search' => 'hydraulics', 'delivery' => ['internal']]))
            ->assertOk()
            ->assertViewHas('programs', fn ($programs) => $programs->pluck('id')->all() === [$internal->id]);
    }

    public function test_job_descriptions_can_be_filtered_by_department(): void
    {
        $department = Department::factory()->create();
        $match = \App\Models\JobDescription::factory()->create([
            'position_id' => \App\Models\Position::factory()->create(['department_id' => $department->id])->id,
        ]);
        \App\Models\JobDescription::factory()->create();

        $this->actingAs($this->admin)
            ->get(route('job-descriptions.index', ['department_id' => [$department->id]]))
            ->assertOk()
            ->assertViewHas('jobDescriptions', fn ($items) => $items->pluck('id')->all() === [$match->id]);
    }

    public function test_audit_log_can_be_filtered_by_user(): void
    {
        $other = User::factory()->create();
        AuditLog::create(['user_id' => $this->admin->id, 'action' => 'created', 'auditable_type' => Employee::class, 'auditable_id' => 1, 'changes' => [], 'created_at' => now()]);
        AuditLog::create(['user_id' => $other->id, 'action' => 'created', 'auditable_type' => Employee::class, 'auditable_id' => 2, 'changes' => [], 'created_at' => now()]);

        $this->actingAs($this->admin)
            ->get(route('audit-logs.index', ['user_id' => [$other->id]]))
            ->assertOk()
            ->assertViewHas('logs', fn ($logs) => $logs->pluck('user_id')->unique()->values()->all() === [$other->id]);
    }

    public function test_users_can_be_filtered_by_password_state(): void
    {
        $pending = User::factory()->create(['must_change_password' => true]);

        $this->actingAs($this->admin)
            ->get(route('admin.users.index', ['password_state' => ['must_change']]))
            ->assertOk()
            ->assertViewHas('users', fn ($users) => $users->pluck('id')->all() === [$pending->id]);
    }
}
