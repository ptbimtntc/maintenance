<?php

namespace App\Http\Controllers;

use App\Enums\RoleName;
use App\Models\Employee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Public, unauthenticated self-service flow: a new employee scans the QR
 * code shown on their profile (see EmployeeController::store()) and fills
 * in their own personal details, without needing a user account. Only the
 * fields listed in Employee::SELF_SERVICE_FIELDS are ever touched here -
 * organizational fields (position, department, supervisor, ...) stay
 * HR-controlled since there's no login to protect them with on this route.
 */
class EmployeeOnboardingController extends Controller
{
    public function edit(string $token): View
    {
        $employee = Employee::where('profile_completion_token', $token)->first();

        return view('onboarding.edit', [
            'employee' => $employee,
            'valid' => $employee?->onboardingLinkIsActive() ?? false,
        ]);
    }

    public function update(Request $request, string $token): View|RedirectResponse
    {
        $employee = Employee::where('profile_completion_token', $token)->first();

        if (! $employee || ! $employee->onboardingLinkIsActive()) {
            return view('onboarding.edit', ['employee' => $employee, 'valid' => false]);
        }

        $this->saveSelfServiceData($request, $employee);

        // The token is kept (not nulled) so revisiting the same link after
        // completion still resolves to this employee and shows a clear
        // "already completed" message instead of a generic "not found".
        // onboardingLinkIsActive() is what actually blocks re-submission.
        $employee->forceFill(['profile_completed_at' => now()])->save();

        return view('onboarding.edit', ['employee' => $employee, 'valid' => false, 'justCompleted' => true]);
    }

    /**
     * Shared, login-protected variant: one link for everyone. The employee
     * is resolved from the logged-in account, so nobody can reach someone
     * else's record through this route. Can be revisited any time to keep
     * contact details up to date.
     */
    public function selfEdit(Request $request): View
    {
        // Visitors without a session land on the shared Guest account. A 403
        // here makes the global handler in bootstrap/app.php drop that Guest
        // session and send them to the login page, then back to this link.
        abort_if($request->user()->hasRole(RoleName::Guest->value), 403);

        return view('onboarding.edit', [
            'employee' => $this->selfEmployee($request),
            'valid' => true,
            'selfService' => true,
            'justCompleted' => (bool) session('profile_saved'),
        ]);
    }

    public function selfUpdate(Request $request): RedirectResponse
    {
        $employee = $this->selfEmployee($request);
        abort_unless($employee, 403);

        $this->saveSelfServiceData($request, $employee);
        $employee->forceFill(['profile_completed_at' => $employee->profile_completed_at ?? now()])->save();

        return redirect()->route('onboarding.self')->with('profile_saved', true);
    }

    private function selfEmployee(Request $request): ?Employee
    {
        $user = $request->user();

        if ($user->hasRole(RoleName::Guest->value)) {
            return null;
        }

        return $user->employee;
    }

    private function saveSelfServiceData(Request $request, Employee $employee): void
    {
        $rules = [
            'gender' => ['nullable', Rule::in(['Male', 'Female'])],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'date_joined' => ['nullable', 'date', 'before_or_equal:today'],
            // Email and phone are mandatory: the app uses them to reach the employee.
            'email' => ['required', 'email', 'max:255', Rule::unique('employees', 'email')->ignore($employee->id)],
            'phone' => ['required', 'string', 'max:30'],
            'technical_background' => ['nullable', Rule::in(Employee::TECHNICAL_BACKGROUNDS)],
            'photo' => ['nullable', 'image', 'max:2048'],
        ];

        if ($employee->isApprentice()) {
            $rules['education'] = ['nullable', 'string', 'max:255'];
        }

        // validate() returns only the keys that have rules, so fields removed
        // from the form (preferred name, years of experience, education for
        // non-apprentices) can never be changed through this flow.
        $data = $request->validate($rules);

        $employee->update(collect($data)->except('photo')->toArray());

        if ($request->hasFile('photo')) {
            $path = $request->file('photo')->store('employee-photos', 'public');
            $employee->update(['photo_path' => $path]);
        }
    }
}
