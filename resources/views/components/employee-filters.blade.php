@props(['keys', 'filters' => [], 'options'])

{{-- Multi-select fields for App\Support\EmployeeFilters (business unit, department, area, team, ...). --}}
@foreach ($keys as $key)
    <x-multi-select-filter :name="$key" :label="\App\Support\EmployeeFilters::FIELDS[$key][0]"
        :options="$options[$key]" :selected="$filters[$key] ?? []" />
@endforeach
