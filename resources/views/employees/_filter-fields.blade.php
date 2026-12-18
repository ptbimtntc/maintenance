{{-- The multi-select filters of the Employees list, shown in the floating filter panel (both views). --}}
<x-multi-select-filter name="business_unit_id" label="All Business Units"
    :options="$businessUnits->pluck('name', 'id')" :selected="$filters['business_unit_id'] ?? []" />

<x-multi-select-filter name="employment_type_id" label="All Employment Types"
    :options="$employmentTypes->pluck('name', 'id')" :selected="$filters['employment_type_id'] ?? []" />

<x-multi-select-filter name="employment_source_id" label="All Employment Sources"
    :options="$employmentSources->pluck('name', 'id')" :selected="$filters['employment_source_id'] ?? []" />

<x-multi-select-filter name="employment_status_id" label="All Statuses"
    :options="$employmentStatuses->pluck('name', 'id')" :selected="$filters['employment_status_id'] ?? []" />

<x-multi-select-filter name="supervisor_id" label="All Supervisors"
    :options="$supervisors->mapWithKeys(fn ($s) => [$s->id => $s->full_name.' ('.$s->employee_number.')'])" :selected="$filters['supervisor_id'] ?? []" />

<x-multi-select-filter name="shift_id" label="All Shifts"
    :options="$shifts->pluck('name', 'id')" :selected="$filters['shift_id'] ?? []" />

<x-multi-select-filter name="department_id" label="All Departments"
    :options="$departments->pluck('name', 'id')" :selected="$filters['department_id'] ?? []" />

<x-multi-select-filter name="maintenance_area_id" label="All Maintenance Areas"
    :options="$maintenanceAreas->pluck('name', 'id')" :selected="$filters['maintenance_area_id'] ?? []" />

<x-multi-select-filter name="maintenance_team_id" label="All Maintenance Teams"
    :options="$maintenanceTeams->pluck('name', 'id')" :selected="$filters['maintenance_team_id'] ?? []" />

<x-multi-select-filter name="position_id" label="All Positions"
    :options="$positions->pluck('title', 'id')" :selected="$filters['position_id'] ?? []" />

<x-multi-select-filter name="skill_position_id" label="All Skill Positions"
    :options="$skillPositions->pluck('name', 'id')" :selected="$filters['skill_position_id'] ?? []" />

<x-multi-select-filter name="workforce_category" label="All Workforce Categories"
    :options="\App\Models\Employee::WORKFORCE_CATEGORIES" :selected="$filters['workforce_category'] ?? []" />

<x-multi-select-filter name="gender" label="All Genders"
    :options="['Male' => 'Male', 'Female' => 'Female']" :selected="$filters['gender'] ?? []" />
