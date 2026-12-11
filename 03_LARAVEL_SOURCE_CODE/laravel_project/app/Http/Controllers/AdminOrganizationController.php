<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AuthorizesPayrollManagement;
use App\Models\CompanyHoliday;
use App\Models\PayrollGroup;
use App\Models\Position;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminOrganizationController extends Controller
{
    use AuthorizesPayrollManagement;

    public function index(Request $request): View
    {
        $workspaceDepartment = $this->authorizePayrollManager($request);

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::in(['employee', 'staff'])],
        ]);
        $search = trim($validated['search'] ?? '');
        $role = $validated['role'] ?? '';
        $accountQuery = User::query()->whereIn('role', ['employee', 'staff']);
        $pendingSetupQuery = (clone $accountQuery)
            ->whereDoesntHave('payrollRecords')
            ->where(function ($query): void {
                $query->whereNull('salary_rate')->orWhere('salary_rate', 0);
            });
        $accountOptions = (clone $pendingSetupQuery)
            ->with('position:id,name')
            ->orderBy('name')
            ->get();
        $accountDepartments = $accountOptions->pluck('department')
            ->filter(static fn ($department): bool => \is_string($department) && trim($department) !== '')
            ->map(static fn (string $department): string => trim($department))
            ->unique()
            ->sort()
            ->values();
        $accounts = (clone $pendingSetupQuery)
            ->with(['position:id,name', 'payrollGroup:id,name'])
            ->when($role !== '', fn ($query) => $query->where('role', $role))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('employee_number', 'like', "%{$search}%")
                        ->orWhere('department', 'like', "%{$search}%")
                        ->orWhere('job_title', 'like', "%{$search}%")
                        ->orWhereHas('position', fn ($positionQuery) => $positionQuery->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('payrollGroup', fn ($groupQuery) => $groupQuery->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();
        $payPeriods = DB::table('employee_shifts')
            ->whereIn('user_id', $accounts->getCollection()->modelKeys())
            ->whereDate('shift_date', '>=', Carbon::today('Asia/Manila')->toDateString())
            ->select('user_id')
            ->selectRaw('MIN(shift_date) as period_start, MAX(shift_date) as period_end')
            ->groupBy('user_id')
            ->get()
            ->mapWithKeys(static function (\stdClass $period): array {
                $start = Carbon::parse($period->period_start)->format('M j, Y');
                $end = Carbon::parse($period->period_end)->format('M j, Y');

                return [$period->user_id => $start === $end ? $start : "{$start} - {$end}"];
            });

        return view('admin.organization.index', [
            'workspaceDepartment' => $workspaceDepartment,
            'positions' => Position::query()->orderBy('name')->get(),
            'accounts' => $accounts,
            'accountOptions' => $accountOptions,
            'accountDepartments' => $accountDepartments,
            'payPeriods' => $payPeriods,
            'search' => $search,
            'role' => $role,
            'totalPayrollAccounts' => (clone $accountQuery)->count(),
            'accountsInPayrollRecords' => (clone $accountQuery)->whereHas('payrollRecords')->count(),
            'pendingPayrollSetupCount' => (clone $pendingSetupQuery)->count(),
        ]);
    }

    public function storePosition(Request $request): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('positions', 'name')],
        ]);
        Position::create($validated);

        return back()->with('status', 'Position added.');
    }

    public function updatePosition(Request $request, Position $position): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('positions', 'name')->ignore($position->id)],
        ]);

        DB::transaction(function () use ($position, $validated): void {
            $position->update($validated);
            User::query()->where('position_id', $position->id)->update(['job_title' => $validated['name']]);
        });

        return back()->with('status', 'Position updated.');
    }

    public function destroyPosition(Request $request, Position $position): RedirectResponse
    {
        $this->authorizeAdmin($request);

        DB::transaction(function () use ($position): void {
            User::query()->where('position_id', $position->id)->update([
                'position_id' => null,
                'job_title' => null,
            ]);
            $position->delete();
        });

        return back()->with('status', 'Position deleted.');
    }

    public function storePayrollGroup(Request $request): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('payroll_groups', 'name')],
        ]);
        PayrollGroup::create($validated);

        return back()->with('status', 'Payroll group added.');
    }

    public function updatePayrollGroup(Request $request, PayrollGroup $payrollGroup): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('payroll_groups', 'name')->ignore($payrollGroup->id)],
        ]);
        $payrollGroup->update($validated);

        return back()->with('status', 'Payroll group updated.');
    }

    public function destroyPayrollGroup(Request $request, PayrollGroup $payrollGroup): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $payrollGroup->delete();

        return back()->with('status', 'Payroll group deleted.');
    }

    public function storeHoliday(Request $request): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $validated = $this->validateHoliday($request);
        CompanyHoliday::create($validated);

        return back()->with('status', 'Company holiday added.');
    }

    public function updateHoliday(Request $request, CompanyHoliday $companyHoliday): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $companyHoliday->update($this->validateHoliday($request, $companyHoliday));

        return back()->with('status', 'Company holiday updated.');
    }

    public function destroyHoliday(Request $request, CompanyHoliday $companyHoliday): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $companyHoliday->delete();

        return back()->with('status', 'Company holiday deleted.');
    }

    /**
     * @return array{name: string, holiday_date: string, type: string}
     */
    private function validateHoliday(Request $request, ?CompanyHoliday $companyHoliday = null): array
    {
        return $request->validate([
            'holiday_date' => ['required', 'date_format:Y-m-d'],
            'type' => ['required', Rule::in(['Regular', 'Special'])],
            'name' => [
                'required',
                'string',
                'max:160',
                Rule::unique('company_holidays', 'name')
                    ->where(fn ($query) => $query->whereDate('holiday_date', $request->input('holiday_date')))
                    ->ignore($companyHoliday?->id),
            ],
        ]);
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()?->role === 'admin', 403);
    }
}
