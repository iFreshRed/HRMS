<?php

namespace App\Http\Controllers;

use App\Models\CompanyHoliday;
use App\Models\PayrollGroup;
use App\Models\Position;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminOrganizationController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeAdmin($request);

        return view('admin.organization.index', [
            'positions' => Position::query()->withCount('users')->orderBy('name')->get(),
            'payrollGroups' => PayrollGroup::query()->withCount('users')->orderBy('name')->get(),
            'companyHolidays' => CompanyHoliday::query()->orderBy('holiday_date')->orderBy('name')->get(),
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
