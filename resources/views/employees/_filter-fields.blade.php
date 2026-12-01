{{-- The multi-select filters of the Employees list, shared by the Gallery rail and the Table filter panel. --}}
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
