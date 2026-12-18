<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Support\EmployeeFilters;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class CompetencyGapAnalysisController extends Controller
{
    /**
     * Aggregate the same per-employee gap rows used by the Skill Matrix
     * (Employee::skillGapRows()) into department-wide findings: which
     * skills, positions and areas need the most development attention.
     *
     * Training suggestions here are explicitly system-generated - they are
     * not approved training decisions, per the project brief.
     */
    private const ORG_FILTERS = ['business_unit_id', 'department_id', 'maintenance_area_id', 'maintenance_team_id', 'position_id'];

    /** Gap Status filter values => labels. */
    public const GAP_STATUSES = [
        'gap' => 'Has gap',
        'incomplete' => 'Assessment incomplete',
        'meets' => 'Meets requirements',
    ];

    public function index(Request $request): View
    {
        $orgFilters = EmployeeFilters::fromRequest($request, self::ORG_FILTERS);
        $search = trim($request->string('search')->toString());
        $gapStatuses = array_values(array_intersect((array) $request->input('gap_status', []), array_keys(self::GAP_STATUSES)));

        $employees = Employee::query()
            ->visibleTo($request->user())
            ->with([
                'position.skillRequirements.skill',
                'position.skillRequirements.requiredCompetencyLevel',
                'skillAssessments.competencyLevel',
                'maintenanceArea',
                'maintenanceTeam',
            ])
            ->search($search)
            ->tap(fn ($q) => EmployeeFilters::apply($q, $orgFilters))
            ->get();

        $employeeSummaries = $employees->map(function (Employee $employee) {
            $rows = $employee->skillGapRows();

            return [
                'employee' => $employee,
                'rows' => $rows,
                'has_gap' => $rows->contains(fn ($row) => $row['status'] === 'gap'),
                'has_incomplete' => $rows->contains(fn ($row) => $row['status'] === 'incomplete'),
            ];
        });

        // Gap Status: "meets" = has requirements, no gap and nothing left unassessed.
        if ($gapStatuses !== []) {
            $employeeSummaries = $employeeSummaries->filter(fn ($summary) => collect($gapStatuses)->contains(fn ($status) => match ($status) {
                'gap' => $summary['has_gap'],
                'incomplete' => $summary['has_incomplete'],
                'meets' => $summary['rows']->isNotEmpty() && ! $summary['has_gap'] && ! $summary['has_incomplete'],
            }))->values();
        }

        $skillBreakdown = $employeeSummaries
            ->flatMap(fn ($summary) => $summary['rows'])
            ->groupBy(fn ($row) => $row['skill']->id)
            ->map(function (Collection $rows) {
                $gapRows = $rows->where('status', 'gap');

                return [
                    'skill' => $rows->first()['skill'],
                    'employees_required' => $rows->count(),
                    'employees_with_gap' => $gapRows->count(),
                    'employees_incomplete' => $rows->where('status', 'incomplete')->count(),
                    'average_gap' => $gapRows->isEmpty() ? null : round($gapRows->avg('gap'), 1),
                ];
            })
            ->sortByDesc('employees_with_gap')
            ->values();

        $positionBreakdown = $employeeSummaries
            ->groupBy(fn ($summary) => $summary['employee']->position_id)
            // groupBy() keys go through PHP array-key casting, which turns a
            // null position_id into the empty-string key '' rather than
            // null - so filtering on $key !== null let those groups through
            // and crashed the view on ->title of a null position.
            ->filter(fn ($group, $key) => $key !== null && $key !== '')
            // A soft-deleted position keeps its position_id but the relation
            // resolves to null, so drop those groups too.
            ->filter(fn (Collection $group) => $group->first()['employee']->position !== null)
            ->map(function (Collection $group) {
                $position = $group->first()['employee']->position;

                return [
                    'position' => $position,
                    'employee_count' => $group->count(),
                    'employees_with_gap' => $group->where('has_gap', true)->count(),
                ];
            })
            ->sortByDesc('employees_with_gap')
            ->values();

        $areaBreakdown = $employeeSummaries
            ->groupBy(fn ($summary) => $summary['employee']->maintenance_area_id)
            ->filter(fn ($group, $key) => $key !== null && $key !== '')
            // Same as above: skip soft-deleted areas whose relation is null.
            ->filter(fn (Collection $group) => $group->first()['employee']->maintenanceArea !== null)
            ->map(function (Collection $group) {
                $area = $group->first()['employee']->maintenanceArea;

                return [
                    'area' => $area,
                    'employee_count' => $group->count(),
                    'employees_with_gap' => $group->where('has_gap', true)->count(),
                ];
            })
            ->sortByDesc('employees_with_gap')
            ->values();

        $trainingRecommendations = $skillBreakdown
            ->filter(fn ($row) => $row['employees_with_gap'] > 0)
            ->take(5);

        return view('competency-gap-analysis.index', [
            'summary' => [
                'employees_with_gaps' => $employeeSummaries->where('has_gap', true)->count(),
                'employees_with_incomplete_assessments' => $employeeSummaries->where('has_incomplete', true)->count(),
                'skills_needing_attention' => $skillBreakdown->where('employees_with_gap', '>', 0)->count(),
                'total_employees_evaluated' => $employeeSummaries->count(),
            ],
            'skillBreakdown' => $skillBreakdown,
            'positionBreakdown' => $positionBreakdown,
            'areaBreakdown' => $areaBreakdown,
            'trainingRecommendations' => $trainingRecommendations,
            'employeesWithGaps' => $employeeSummaries->where('has_gap', true)->values(),
            'orgFilterKeys' => self::ORG_FILTERS,
            'orgFilterOptions' => EmployeeFilters::options(self::ORG_FILTERS),
            'filters' => ['search' => $search, 'gap_status' => $gapStatuses] + $orgFilters,
        ]);
    }
}
