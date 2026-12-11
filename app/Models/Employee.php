<?php

namespace App\Models;

use App\Concerns\Auditable;
use App\Enums\PermissionName;
use App\Enums\RoleName;
use App\Models\Scopes\ExcludePlantManagerScope;
use Database\Factories\EmployeeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

#[Fillable([
    'employee_number', 'lototo_number', 'sap_id', 'license_number', 'full_name', 'preferred_name', 'photo_path', 'gender', 'date_of_birth',
    'email', 'phone', 'department_id', 'business_unit_id', 'division_id', 'maintenance_area_id', 'maintenance_team_id',
    'position_id', 'skill_position_id', 'employment_type_id', 'employment_source_id', 'workforce_category',
    'employment_status_id', 'location_id', 'shift_id',
    'supervisor_id', 'manager_id', 'date_joined', 'education', 'technical_background',
    'years_of_experience', 'notes', 'user_id', 'created_by', 'updated_by',
])]
class Employee extends Model
{
    /** @use HasFactory<EmployeeFactory> */
    use Auditable, HasFactory, SoftDeletes;

    /**
     * Workforce classification: BC (Blue Collar - operator/technician level),
     * WCM (White Collar Management - staff and above), or INTERN (SMK/PKL
     * students and university interns - neither BC nor WCM).
     */
    public const WORKFORCE_CATEGORIES = [
        'BC' => 'Blue Collar (BC)',
        'WCM' => 'White Collar Management (WCM)',
        'INTERN' => 'Internship (Non BC/WCM)',
    ];

    /**
     * Fields a brand-new employee is allowed to fill in themselves via the
     * QR/link-based onboarding form (see EmployeeOnboardingController) -
     * personal, self-known details only. Organizational fields (position,
     * department, supervisor, employment status, ...) stay HR-controlled
     * and are deliberately excluded, since that unauthenticated form has no
     * login to protect them with.
     */
    public const TECHNICAL_BACKGROUNDS = ['ELECTRIC', 'MECHANIC'];

    public const SELF_SERVICE_FIELDS = [
        'photo_path', 'gender', 'date_of_birth', 'date_joined', 'email', 'phone',
        'technical_background', 'education', // education: apprentices only
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(new ExcludePlantManagerScope);

        static::saved(function (Employee $employee): void {
            if ($employee->wasChanged('email')) {
                $employee->syncUserEmail();
            }
        });
    }

    public function syncUserEmail(): void
    {
        if (blank($this->email) || $this->user_id === null) {
            return;
        }

        $user = $this->user()->first();

        if ($user && $user->email !== $this->email) {
            $user->forceFill(['email' => $this->email])->save();
        }

        $this->setRelation('user', $user);
    }

    /**
     * The Plant Manager record (null if none is set up yet), the one employee
     * every other query hides - see ExcludePlantManagerScope.
     */
    /**
     * Trade letter derived from the free-text technical_background: M for
     * mechanic, E for electric, null for anything else (instrumentation,
     * blank, ...). Matched by prefix since the data mixes "MECHANIC" and
     * "Mechanical", "ELECTRIC" and "Electrical".
     */
    public function technicalTrade(): ?string
    {
        $background = strtolower(trim((string) $this->technical_background));

        return match (true) {
            str_starts_with($background, 'mech') => 'M',
            str_starts_with($background, 'elec') => 'E',
            default => null,
        };
    }

    public static function plantManager(): ?self
    {
        return static::withoutGlobalScope(ExcludePlantManagerScope::class)
            ->whereIn('skill_position_id', SkillPosition::plantManagerIds())
            ->orderBy('id')
            ->first();
    }

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'date_joined' => 'date',
            'profile_completion_expires_at' => 'datetime',
            'profile_completed_at' => 'datetime',
        ];
    }

    /**
     * Generates (or replaces) the one-time onboarding token a new employee
     * uses to complete their own profile, valid for 14 days.
     */
    public function generateOnboardingToken(): string
    {
        $token = Str::random(40);

        $this->forceFill([
            'profile_completion_token' => $token,
            'profile_completion_expires_at' => now()->addDays(14),
            'profile_completed_at' => null,
        ])->save();

        return $token;
    }

    public function isApprentice(): bool
    {
        $type = $this->employmentType;

        return $type !== null
            && (strtoupper((string) $type->code) === 'APPR' || strcasecmp(trim((string) $type->name), 'Apprentice') === 0);
    }

    public function onboardingLinkIsActive(): bool
    {
        return $this->profile_completion_token !== null
            && $this->profile_completed_at === null
            && $this->profile_completion_expires_at?->isFuture();
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function businessUnit(): BelongsTo
    {
        return $this->belongsTo(BusinessUnit::class);
    }

    public function maintenanceArea(): BelongsTo
    {
        return $this->belongsTo(MaintenanceArea::class);
    }

    public function maintenanceTeam(): BelongsTo
    {
        return $this->belongsTo(MaintenanceTeam::class);
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function skillOverrides(): HasMany
    {
        return $this->hasMany(EmployeeSkillOverride::class);
    }

    /**
     * Ids of the skills on this employee's checklist: the position default,
     * plus skills a supervisor added, minus skills they removed.
     *
     * @return array<int, int>
     */
    public function checklistSkillIds(): array
    {
        $defaults = $this->position ? $this->position->skills()->pluck('skills.id') : collect();
        $overrides = $this->skillOverrides()->pluck('action', 'skill_id');

        return $defaults
            ->merge($overrides->filter(fn ($action) => $action === 'add')->keys())
            ->diff($overrides->filter(fn ($action) => $action === 'remove')->keys())
            ->unique()->values()->all();
    }

    public function skillPosition(): BelongsTo
    {
        return $this->belongsTo(SkillPosition::class);
    }

    public function employmentType(): BelongsTo
    {
        return $this->belongsTo(EmploymentType::class);
    }

    public function employmentSource(): BelongsTo
    {
        return $this->belongsTo(EmploymentSource::class);
    }

    public function employmentStatus(): BelongsTo
    {
        return $this->belongsTo(EmploymentStatus::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'supervisor_id');
    }

    /**
     * The raw manager_id column/relation - kept in the schema but
     * deliberately unused everywhere else in the app. "Manager" isn't
     * meant to be filled in by hand; see inferredManager() for the field
     * actually shown on the employee profile.
     */
    public function manager(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'manager_id');
    }

    /**
     * The employee's manager, inferred by walking up the supervisor chain
     * (supervisor, supervisor's supervisor, ...) until reaching someone
     * with the Maintenance Manager role. Returns null if the chain runs out
     * (max 10 hops, guarding against a bad/circular supervisor_id) or no
     * such person is found - never falls back to the unused manager_id
     * column.
     */
    public function inferredManager(): ?self
    {
        $current = $this->supervisor;
        $hops = 0;

        while ($current !== null && $hops < 10) {
            if ($current->user?->hasRole(RoleName::MaintenanceManager->value)) {
                return $current;
            }

            $current = $current->supervisor;
            $hops++;
        }

        return null;
    }

    public function directReports(): HasMany
    {
        return $this->hasMany(Employee::class, 'supervisor_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Active means the employee's current employment status is configured
     * to count as active (see EmploymentStatus::counts_as_active) - never
     * inferred from the mere presence of a row.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereHas('employmentStatus', fn (Builder $q) => $q->where('counts_as_active', true));
    }

    public function skillAssessments(): HasMany
    {
        return $this->hasMany(EmployeeSkillAssessment::class);
    }

    public function trainingRecords(): HasMany
    {
        return $this->hasMany(TrainingRecord::class);
    }

    public function trainingParticipations(): HasMany
    {
        return $this->hasMany(TrainingParticipant::class);
    }

    public function developmentPlans(): HasMany
    {
        return $this->hasMany(EmployeeDevelopmentPlan::class);
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    public function lototoActivities(): HasMany
    {
        return $this->hasMany(LototoActivity::class);
    }

    /**
     * The most recent assessment per skill, keyed by skill_id. Missing
     * assessments are simply absent from the collection - never treated as
     * an implicit competency level.
     */
    public function currentSkillAssessments(): Collection
    {
        return $this->skillAssessments()
            ->with(['skill', 'competencyLevel'])
            ->orderByDesc('assessment_date')
            ->orderByDesc('id')
            ->get()
            ->unique('skill_id')
            ->keyBy('skill_id');
    }

    /**
     * One row per skill required by this employee's position, comparing
     * their current assessed level against what's required. This is the
     * single source of truth for gap status - reused by the employee
     * profile, the Skill Matrix, the Dashboard, and Competency Gap
     * Analysis, so the definition of "gap" never drifts between them.
     *
     * Status is one of: 'meets', 'exceeds', 'gap', 'incomplete'.
     */
    public function skillGapRows(): Collection
    {
        // Uses the relation as already loaded when eager-loaded by the
        // caller (important when computing this across many employees at
        // once, e.g. Competency Gap Analysis) - falls back to a lazy query
        // for single-employee use such as the employee profile page.
        $requirements = $this->position?->skillRequirements ?? collect();

        $currentLevels = $this->currentSkillAssessments();

        // A requirement whose skill was (soft-)deleted from the catalog has no
        // skill to compare against, so it is left out rather than breaking
        // every screen that lists gap rows.
        return $requirements->filter(fn (PositionSkillRequirement $requirement) => $requirement->skill !== null)
            ->map(function (PositionSkillRequirement $requirement) use ($currentLevels) {
                $current = $currentLevels->get($requirement->skill_id)?->competencyLevel;
                $required = $requirement->requiredCompetencyLevel;
                $gap = $current ? $required->level_number - $current->level_number : null;

                $status = match (true) {
                    is_null($current) => 'incomplete',
                    $gap > 0 => 'gap',
                    $gap === 0 => 'meets',
                    default => 'exceeds',
                };

                return [
                    'skill' => $requirement->skill,
                    'current' => $current,
                    'required' => $required,
                    'gap' => $gap,
                    'status' => $status,
                ];
            });
    }

    /**
     * The single source of truth for "which employees can this user see",
     * reused by the Employee list/profile, Skill Matrix, Competency Gap
     * Analysis, Training Records, Certificates, and Development Plans, so
     * visibility can never drift between modules.
     *
     * - ViewAllEmployees: no restriction (Administrator, People Development,
     *   and the Guest read-only account).
     * - ViewSubordinateEmployees: the viewer's own record plus their direct
     *   reports only (one level - not the whole reporting chain beneath
     *   them). A viewer with no direct reports simply sees only themselves.
     * - ViewOwnEmployee: only the viewer's own record.
     * - None of the above: sees nothing (viewAny() on the policy already
     *   blocks reaching these screens in that case).
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->hasPermissionTo(PermissionName::ViewAllEmployees->value)) {
            return $query;
        }

        $viewerEmployeeId = $user->employee?->id;

        if ($user->hasPermissionTo(PermissionName::ViewSubordinateEmployees->value)) {
            return $query->where(function (Builder $q) use ($viewerEmployeeId) {
                $q->where('id', $viewerEmployeeId ?? 0)
                    ->orWhere('supervisor_id', $viewerEmployeeId ?? 0);
            });
        }

        if ($user->hasPermissionTo(PermissionName::ViewOwnEmployee->value)) {
            return $query->where('id', $viewerEmployeeId ?? 0);
        }

        return $query->whereRaw('1 = 0');
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $q->where('full_name', 'like', "%{$term}%")
                ->orWhere('employee_number', 'like', "%{$term}%")
                ->orWhere('lototo_number', 'like', "%{$term}%")
                ->orWhere('sap_id', 'like', "%{$term}%");
        });
    }
}
