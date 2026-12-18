<?php

namespace App\Http\Controllers;

use App\Enums\PermissionName;
use App\Http\Requests\StoreDevelopmentPlanRequest;
use App\Models\CompetencyLevel;
use App\Models\Employee;
use App\Models\EmployeeDevelopmentPlan;
use App\Models\Skill;
use App\Models\TrainingProgram;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmployeeDevelopmentPlanController extends Controller
{
    use \App\Concerns\FiltersByMultipleIds;

    public function index(Request $request): View
    {
        $statuses = $this->valueList($request->input('status'));
        $priorities = $this->valueList($request->input('priority'));
        $actions = array_values(array_intersect($this->valueList($request->input('development_action')), array_keys(EmployeeDevelopmentPlan::ACTIONS)));
        $mentorIds = $this->idList($request->input('mentor_employee_id'));
        $orgFilters = \App\Support\EmployeeFilters::fromRequest($request, ['maintenance_team_id']);
        $search = trim($request->string('employee_search')->toString());

        $plans = EmployeeDevelopmentPlan::query()
            ->whereHas('employee', fn ($eq) => $eq->visibleTo($request->user()))
            ->with('employee')
            ->when($statuses !== [], fn ($q) => $q->whereIn('status', $statuses))
            ->when($priorities !== [], fn ($q) => $q->whereIn('priority', $priorities))
            ->when($actions !== [], fn ($q) => $q->whereIn('development_action', $actions))
            ->when($mentorIds !== [], fn ($q) => $q->whereIn('mentor_employee_id', $mentorIds))
            ->when(filled($search), fn ($q) => $q->whereHas('employee', fn ($eq) => $eq->search($search)))
            ->tap(fn ($q) => \App\Support\EmployeeFilters::apply($q, $orgFilters, 'employee'))
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('development-plans.index', [
            'plans' => $plans,
            'statuses' => EmployeeDevelopmentPlan::STATUSES,
            'priorities' => EmployeeDevelopmentPlan::PRIORITIES,
            'actions' => EmployeeDevelopmentPlan::ACTIONS,
            // Only people who actually mentor a plan the viewer can see.
            'mentors' => Employee::query()
                ->whereIn('id', EmployeeDevelopmentPlan::query()
                    ->whereHas('employee', fn ($eq) => $eq->visibleTo($request->user()))
                    ->whereNotNull('mentor_employee_id')->select('mentor_employee_id'))
                ->orderBy('full_name')
                ->get(['id', 'full_name', 'employee_number'])
                ->mapWithKeys(fn ($m) => [$m->id => $m->full_name.' ('.$m->employee_number.')']),
            'teams' => \App\Support\EmployeeFilters::options(['maintenance_team_id'])['maintenance_team_id'],
            'filters' => [
                'employee_search' => $search,
                'status' => $statuses,
                'priority' => $priorities,
                'development_action' => $actions,
                'mentor_employee_id' => $mentorIds,
            ] + $orgFilters,
        ]);
    }

    public function create(Employee $employee): View
    {
        $this->authorize('view', $employee);
        $this->authorize(PermissionName::ManageDevelopmentPlans->value);

        return view('development-plans.form', [
            'employee' => $employee,
            'plan' => null,
            ...$this->formOptions($employee),
        ]);
    }

    public function store(StoreDevelopmentPlanRequest $request, Employee $employee): RedirectResponse
    {
        $this->authorize('view', $employee);

        $employee->developmentPlans()->create([
            ...$request->validated(),
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('employees.show', array_filter(['employee' => $employee, 'from' => $request->input('from')]))
            ->with('status', 'Development plan created.')
            ->with('activeTab', 'development');
    }

    public function edit(Employee $employee, EmployeeDevelopmentPlan $plan): View
    {
        $this->authorize('view', $employee);
        $this->authorize(PermissionName::ManageDevelopmentPlans->value);
        abort_unless($plan->employee_id === $employee->id, 404);

        return view('development-plans.form', [
            'employee' => $employee,
            'plan' => $plan,
            ...$this->formOptions($employee),
        ]);
    }

    public function update(StoreDevelopmentPlanRequest $request, Employee $employee, EmployeeDevelopmentPlan $plan): RedirectResponse
    {
        $this->authorize('view', $employee);
        abort_unless($plan->employee_id === $employee->id, 404);

        $plan->update($request->validated());

        return redirect()->route('employees.show', array_filter(['employee' => $employee, 'from' => $request->input('from')]))
            ->with('status', 'Development plan updated.')
            ->with('activeTab', 'development');
    }

    public function destroy(Request $request, Employee $employee, EmployeeDevelopmentPlan $plan): RedirectResponse
    {
        $this->authorize('view', $employee);
        $this->authorize(PermissionName::ManageDevelopmentPlans->value);
        abort_unless($plan->employee_id === $employee->id, 404);

        $plan->delete();

        return redirect()->route('employees.show', array_filter(['employee' => $employee, 'from' => $request->input('from')]))
            ->with('status', 'Development plan removed.')
            ->with('activeTab', 'development');
    }

    private function formOptions(Employee $employee): array
    {
        return [
            'skills' => Skill::where('is_active', true)->orderBy('name')->get(),
            'competencyLevels' => CompetencyLevel::where('is_active', true)->orderBy('level_number')->get(),
            'trainingPrograms' => TrainingProgram::where('status', 'active')->orderBy('title')->get(),
            'possibleMentors' => Employee::where('id', '!=', $employee->id)->orderBy('full_name')->get(['id', 'full_name', 'employee_number']),
            'actions' => EmployeeDevelopmentPlan::ACTIONS,
            'priorities' => EmployeeDevelopmentPlan::PRIORITIES,
            'statuses' => EmployeeDevelopmentPlan::STATUSES,
        ];
    }
}
