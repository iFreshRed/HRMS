<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\PayrollGroup;
use App\Models\Position;
use App\Models\User;
use App\Services\ProfileNotificationService;
use App\Services\SecondaryEmailVerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class AdminEmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $workspaceDepartment = $this->accountManagementDepartment($request);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'department' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['Active', 'Inactive'])],
        ]);
        $search = trim($filters['search'] ?? '');

        $employees = User::query()
            ->where('role', 'employee')
            ->with(['position:id,name', 'payrollGroup:id,name'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('employee_number', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($filters['department'] ?? null, fn ($query, $department) => $query->where('department', $department))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('employment_status', $status))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();
        $staffFilters = $request->validate([
            'staff_search' => ['nullable', 'string', 'max:120'],
            'staff_department' => ['nullable', 'string', 'max:255'],
            'staff_status' => ['nullable', Rule::in(['Active', 'Inactive'])],
        ]);
        $staffSearch = trim($staffFilters['staff_search'] ?? '');
        $staffAccounts = User::query()
            ->where('role', 'staff')
            ->with(['position:id,name', 'payrollGroup:id,name'])
            ->when($staffSearch !== '', function ($query) use ($staffSearch): void {
                $query->where(function ($query) use ($staffSearch): void {
                    $query->where('name', 'like', "%{$staffSearch}%")
                        ->orWhere('employee_number', 'like', "%{$staffSearch}%")
                        ->orWhere('email', 'like', "%{$staffSearch}%")
                        ->orWhere('department', 'like', "%{$staffSearch}%")
                        ->orWhere('job_title', 'like', "%{$staffSearch}%")
                        ->orWhereHas('position', fn ($positionQuery) => $positionQuery->where('name', 'like', "%{$staffSearch}%"));
                });
            })
            ->when($staffFilters['staff_department'] ?? null, fn ($query, $department) => $query->where('department', $department))
            ->when($staffFilters['staff_status'] ?? null, fn ($query, $status) => $query->where('employment_status', $status))
            ->orderBy('name')
            ->paginate(15, ['*'], 'staff_page')
            ->withQueryString();
        $employeeAccounts = User::query()->where('role', 'employee');
        $accountSummary = [
            'total' => (clone $employeeAccounts)->count(),
            'active' => (clone $employeeAccounts)->where('employment_status', 'Active')->count(),
            'inactive' => (clone $employeeAccounts)->where('employment_status', 'Inactive')->count(),
        ];

        return view('admin.account-management.index', [
            'employees' => $employees,
            'staffAccounts' => $staffAccounts,
            'accountSummary' => $accountSummary,
            'workspaceDepartment' => $workspaceDepartment,
            'departments' => Department::query()->orderBy('name')->pluck('name'),
            'transferDepartments' => Department::query()->where('status', 'Active')->orderBy('name')->pluck('name'),
            'payrollGroups' => PayrollGroup::query()->orderBy('name')->get(['id', 'name']),
            'filters' => [
                'search' => $search,
                'department' => $filters['department'] ?? '',
                'status' => $filters['status'] ?? '',
            ],
            'staffFilters' => [
                'search' => $staffSearch,
                'department' => $staffFilters['staff_department'] ?? '',
                'status' => $staffFilters['staff_status'] ?? '',
            ],
        ]);
    }

    public function create(Request $request): View
    {
        $accountManagement = $request->routeIs('admin.account-management.employees.create');
        $workspaceDepartment = $accountManagement
            ? $this->accountManagementDepartment($request)
            : null;
        abort_unless($accountManagement || $request->user()->role === 'admin', 403);

        return view('admin.employees.create', [
            'departments' => Department::query()
                ->where('status', 'Active')
                ->orderBy('name')
                ->pluck('name'),
            'positions' => Position::query()->orderBy('name')->get(['id', 'name']),
            'payrollGroups' => PayrollGroup::query()->orderBy('name')->get(['id', 'name']),
            'accountManagement' => $accountManagement,
            'workspaceDepartment' => $workspaceDepartment,
        ]);
    }

    public function store(Request $request, ProfileNotificationService $profileNotifications): RedirectResponse
    {
        $accountManagement = $request->routeIs('admin.account-management.employees.store');
        if ($accountManagement) {
            $this->accountManagementDepartment($request);
        } else {
            abort_unless($request->user()->role === 'admin', 403);
        }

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
            'password' => ['required', 'confirmed', Rules\Password::min(4)],
        ]);

        $position = isset($validated['position_id'])
            ? Position::query()->findOrFail($validated['position_id'])
            : null;

        $employee = User::create([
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
            'job_title' => $position?->name ?? 'Team member',
            'payroll_group_id' => $validated['payroll_group_id'] ?? null,
            'salary_rate_basis' => 'monthly',
            'hire_date' => now('Asia/Manila')->toDateString(),
            'password' => Hash::make($validated['password']),
            'role' => 'employee',
        ]);
        $profileNotifications->notifyAccountCreated($employee);

        return redirect()->route(
            $accountManagement
                ? 'admin.account-management.index'
                : 'dashboard',
        )
            ->with('status', 'Employee account created. Share the temporary password with the employee.');
    }

    public function resetPassword(
        Request $request,
        User $employee,
        ProfileNotificationService $profileNotifications,
    ): RedirectResponse {
        $this->accountManagementDepartment($request);
        abort_unless($employee->role === 'employee', 404);

        $validated = $request->validate([
            'password' => ['required', 'confirmed', Rules\Password::min(4)],
        ]);

        DB::transaction(function () use ($employee, $validated): void {
            $employee->forceFill([
                'password' => Hash::make($validated['password']),
                'remember_token' => Str::random(60),
            ])->save();
            DB::table('sessions')->where('user_id', $employee->getKey())->delete();
            DB::table('password_reset_tokens')->where('email', $employee->email)->delete();
        });
        $profileNotifications->notifyPasswordChanged(
            $employee,
            'Your password was reset by HR. Contact HR immediately if you did not expect this change.',
        );

        return redirect()
            ->route('admin.account-management.index')
            ->with('status', "Password updated for {$employee->name}. Share the new temporary password with them.");
    }

    public function updatePosition(Request $request, User $employee): RedirectResponse
    {
        $this->accountManagementDepartment($request);
        abort_unless($employee->role === 'employee', 404);

        $validated = $request->validate([
            'position' => ['required', 'string', 'max:255'],
        ]);
        $positionName = trim($validated['position']);
        $position = Position::query()->where('name', $positionName)->first();

        $employee->update([
            'position_id' => $position?->getKey(),
            'job_title' => $positionName,
        ]);
        $employeeName = (string) $employee->getAttribute('name');

        return redirect()
            ->route('admin.account-management.index')
            ->with('status', "Position updated for {$employeeName}.");
    }

    public function transferDepartment(Request $request, User $employee): RedirectResponse
    {
        $actor = $request->user();
        abort_unless(\in_array($actor->role, ['admin', 'staff'], true), 403);
        abort_unless($employee->role === 'employee', 404);

        $managedDepartment = $actor->role === 'staff'
            ? Department::query()->where('staff_user_id', $actor->getKey())->first()
            : null;
        if ($actor->role === 'staff') {
            abort_unless($managedDepartment !== null, 403);

            $managedDepartmentName = (string) $managedDepartment->getAttribute('name');
            $managedDepartmentCode = (string) $managedDepartment->getAttribute('code');
            $isHumanResourcesStaff = mb_strtolower(trim($managedDepartmentName)) === 'human resources'
                || mb_strtolower(trim($managedDepartmentCode)) === 'hr';
            if (! $isHumanResourcesStaff) {
                abort_unless($employee->getAttribute('department') === $managedDepartmentName, 404);
            }
        }

        $currentDepartment = $employee->getAttribute('department');
        $validated = $request->validate([
            'department' => [
                'required',
                'string',
                'max:80',
                Rule::exists('departments', 'name')->where('status', 'Active'),
                Rule::notIn([$currentDepartment]),
            ],
        ], [
            'department.exists' => 'Choose an active department.',
            'department.not_in' => 'Choose a department other than the employee’s current department.',
        ]);

        $employeeName = (string) $employee->getAttribute('name');
        DB::transaction(function () use ($employee, $employeeName, $currentDepartment, $validated): void {
            if ($currentDepartment) {
                Department::query()
                    ->where('name', $currentDepartment)
                    ->where('lead_name', $employeeName)
                    ->update(['lead_name' => null, 'updated_at' => now()]);
            }

            $employee->update(['department' => $validated['department']]);
        });

        return redirect()->back()
            ->with('status', "{$employeeName} was transferred to {$validated['department']}.");
    }

    public function updatePayrollGroup(Request $request, User $account): RedirectResponse
    {
        $this->accountManagementDepartment($request);
        abort_unless(\in_array($account->role, ['employee', 'staff'], true), 404);

        $validated = $request->validate([
            'payroll_group_id' => ['nullable', 'integer', Rule::exists('payroll_groups', 'id')],
        ]);
        $account->update(['payroll_group_id' => $validated['payroll_group_id'] ?? null]);
        $accountName = (string) $account->getAttribute('name');

        return redirect()
            ->route('admin.account-management.index')
            ->with('status', "Payroll group updated for {$accountName}.");
    }

    private function accountManagementDepartment(Request $request): ?Department
    {
        $user = $request->user();

        if ($user->role === 'admin') {
            return null;
        }

        abort_unless($user->role === 'staff', 403);

        $department = Department::query()
            ->where('staff_user_id', $user->getKey())
            ->where(function ($query): void {
                $query->whereRaw('LOWER(TRIM(name)) = ?', ['human resources'])
                    ->orWhereRaw('LOWER(TRIM(code)) = ?', ['hr']);
            })
            ->first();

        abort_unless($department !== null, 403);

        return $department;
    }

    public function updateSecondaryEmail(
        Request $request,
        User $employee,
        SecondaryEmailVerificationService $verification,
        ProfileNotificationService $profileNotifications,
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
            $profileNotifications->notifySignInDetailsChanged($employee);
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
