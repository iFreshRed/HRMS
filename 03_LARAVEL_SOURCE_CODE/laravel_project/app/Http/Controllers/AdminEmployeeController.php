<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\PayrollGroup;
use App\Models\Position;
use App\Models\User;
use App\Services\SecondaryEmailVerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class AdminEmployeeController extends Controller
{
    public function create(Request $request): View
    {
        abort_unless($request->user()->role === 'admin', 403);

        return view('admin.employees.create', [
            'departments' => Department::query()
                ->where('status', 'Active')
                ->orderBy('name')
                ->pluck('name'),
            'positions' => Position::query()->orderBy('name')->get(['id', 'name']),
            'payrollGroups' => PayrollGroup::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->role === 'admin', 403);

        $validated = $request->validate([
            'firstName' => ['required', 'string', 'max:120'],
            'middleName' => ['nullable', 'string', 'max:120'],
            'lastName' => ['required', 'string', 'max:120'],
            'employeeNo' => ['required', 'string', 'alpha_dash', 'max:32', 'unique:users,employee_number'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email', 'unique:users,secondary_email'],
            'department' => ['required', 'string', Rule::exists('departments', 'name')->where('status', 'Active')],
            'contact_number' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:2000'],
            'gender' => ['nullable', Rule::in(['Female', 'Male', 'Other', 'Prefer not to say'])],
            'position_id' => ['nullable', 'integer', Rule::exists('positions', 'id')],
            'payroll_group_id' => ['nullable', 'integer', Rule::exists('payroll_groups', 'id')],
            'salary_rate' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99', 'decimal:0,2'],
            'hire_date' => ['nullable', 'date_format:Y-m-d'],
            'password' => ['required', 'confirmed', Rules\Password::min(4)],
        ]);

        $position = isset($validated['position_id'])
            ? Position::query()->findOrFail($validated['position_id'])
            : null;

        User::create([
            'name' => trim(implode(' ', array_filter([
                $validated['firstName'],
                $validated['middleName'] ?? null,
                $validated['lastName'],
            ]))),
            'first_name' => $validated['firstName'],
            'middle_name' => $validated['middleName'] ?? null,
            'last_name' => $validated['lastName'],
            'employee_number' => $validated['employeeNo'],
            'email' => $validated['email'],
            'department' => $validated['department'],
            'contact_number' => $validated['contact_number'] ?? null,
            'address' => $validated['address'] ?? null,
            'gender' => $validated['gender'] ?? null,
            'position_id' => $position?->id,
            'job_title' => $position?->name,
            'payroll_group_id' => $validated['payroll_group_id'] ?? null,
            'salary_rate' => $validated['salary_rate'] ?? null,
            'salary_rate_basis' => 'monthly',
            'hire_date' => $validated['hire_date'] ?? null,
            'password' => Hash::make($validated['password']),
            'role' => 'employee',
        ]);

        return redirect()
            ->route('dashboard')
            ->with('status', 'Employee account created. Share the temporary password with the employee.');
    }

    public function updateSecondaryEmail(
        Request $request,
        User $employee,
        SecondaryEmailVerificationService $verification,
    ): JsonResponse {
        abort_unless($request->user()->role === 'admin', 403);
        abort_unless($employee->role === 'employee', 404);

        $validated = $request->validate([
            'secondary_email' => [
                'nullable',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::notIn([$employee->email]),
                Rule::unique('users', 'email')->ignore($employee->id),
                Rule::unique('users', 'secondary_email')->ignore($employee->id),
            ],
        ]);

        $secondaryEmailChanged = $employee->secondary_email !== ($validated['secondary_email'] ?? null);

        if ($secondaryEmailChanged) {
            DB::transaction(function () use ($employee, $validated): void {
                $employee->secondary_email = $validated['secondary_email'] ?? null;
                $employee->secondary_email_verified_at = null;
                $employee->save();
                DB::table('password_reset_tokens')->where('email', $employee->email)->delete();
            });
        }

        if ($employee->secondary_email && ! $employee->secondary_email_verified_at) {
            $verification->send($employee);
        }

        return response()->json([
            'secondary_email' => $employee->secondary_email,
            'secondary_email_verified' => $employee->secondary_email_verified_at !== null,
        ]);
    }

    public function destroy(Request $request, User $employee): JsonResponse
    {
        abort_unless($request->user()->role === 'admin', 403);
        abort_unless($employee->role === 'employee', 404);

        DB::transaction(function () use ($employee): void {
            DB::table('sessions')->where('user_id', $employee->getKey())->delete();
            DB::table('password_reset_tokens')->where('email', $employee->email)->delete();
            Department::query()
                ->where('name', $employee->department)
                ->where('lead_name', $employee->name)
                ->update(['lead_name' => null, 'updated_at' => now()]);

            if (! $employee->delete()) {
                abort(500, 'The employee account could not be deleted.');
            }
        });

        return response()->json(['message' => 'Employee account deleted.']);
    }
}
