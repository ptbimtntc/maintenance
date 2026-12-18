<?php

namespace App\Support;

use App\Models\BusinessUnit;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmploymentType;
use App\Models\MaintenanceArea;
use App\Models\MaintenanceTeam;
use App\Models\Position;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * The organisational filters many list pages share (business unit,
 * department, area, team, position, shift, supervisor, employment type),
 * each a multi-select on a column of the employees table. Read them with
 * fromRequest(), narrow a query with apply() (directly on employees, or
 * through a relation such as "employee"), and render the fields with
 * <x-employee-filters :keys=".." :filters=".." :options="EmployeeFilters::options(..)" />.
 */
class EmployeeFilters
{
    /** filter key => [label, model, display column] */
    public const FIELDS = [
        'business_unit_id' => ['All Business Units', BusinessUnit::class, 'name'],
        'department_id' => ['All Departments', Department::class, 'name'],
        'maintenance_area_id' => ['All Maintenance Areas', MaintenanceArea::class, 'name'],
        'maintenance_team_id' => ['All Maintenance Teams', MaintenanceTeam::class, 'name'],
        'position_id' => ['All Positions', Position::class, 'title'],
        'shift_id' => ['All Shifts', Shift::class, 'name'],
        'employment_type_id' => ['All Employment Types', EmploymentType::class, 'name'],
        'supervisor_id' => ['All Supervisors', null, null],
    ];

    /**
     * @param  list<string>  $keys
     * @return array<string, list<int>>
     */
    public static function fromRequest(Request $request, array $keys): array
    {
        return collect($keys)->mapWithKeys(fn (string $key) => [$key => collect((array) $request->input($key, []))
            ->filter(fn ($id) => is_numeric($id))
            ->map(fn ($id) => (int) $id)
            ->unique()->values()->all(),
        ])->all();
    }

    /**
     * @param  array<string, list<int>>  $filters
     */
    public static function apply(Builder $query, array $filters, ?string $relation = null): Builder
    {
        $active = array_filter($filters, fn ($ids) => $ids !== []);
        if ($active === []) {
            return $query;
        }

        $constrain = function (Builder $q) use ($active) {
            foreach ($active as $column => $ids) {
                $q->whereIn($q->getModel()->qualifyColumn($column), $ids);
            }
        };

        return $relation ? $query->whereHas($relation, $constrain) : tap($query, $constrain);
    }

    /**
     * Option lists for <x-employee-filters>, id => label.
     *
     * @param  list<string>  $keys
     * @return array<string, Collection>
     */
    public static function options(array $keys, ?User $user = null): array
    {
        return collect($keys)->mapWithKeys(function (string $key) use ($user) {
            [, $model, $column] = self::FIELDS[$key];

            if ($key === 'supervisor_id') {
                return [$key => Employee::query()
                    ->when($user, fn ($q) => $q->visibleTo($user))
                    ->whereHas('directReports')
                    ->orderBy('full_name')
                    ->get(['id', 'full_name', 'employee_number'])
                    ->mapWithKeys(fn ($s) => [$s->id => $s->full_name.' ('.$s->employee_number.')'])];
            }

            return [$key => $model::where('is_active', true)->orderBy($column)->pluck($column, 'id')];
        })->all();
    }
}
