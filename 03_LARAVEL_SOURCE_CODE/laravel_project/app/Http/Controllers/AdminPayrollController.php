<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AuthorizesPayrollManagement;
use App\Models\PayrollRecord;
use App\Models\Position;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminPayrollController extends Controller
{
    use AuthorizesPayrollManagement;

    public function updateAccountSetup(Request $request, User $account): RedirectResponse
    {
        $this->authorizePayrollManager($request);
        $operator = $request->user();
        abort_unless($operator instanceof User, 403);
        abort_unless(\in_array($account->role, ['employee', 'staff'], true), 404);
        $userId = $request->input('user_id');
        abort_unless(
            (\is_string($userId) || \is_int($userId))
                && (string) $userId === (string) $account->getKey(),
            404,
        );
        abort_unless(
            ($account->salary_rate === null || (float) $account->salary_rate === 0.0)
                && ! $account->payrollRecords()->exists(),
            404,
        );

        $setup = $request->validate([
            'position' => ['nullable', 'string', 'max:255'],
            'salary_rate' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:9999999999.99'],
        ]);
        $shiftRange = DB::table('employee_shifts')
            ->where('user_id', $account->getKey())
            ->whereDate('shift_date', '>=', Carbon::today('Asia/Manila')->toDateString())
            ->selectRaw('MIN(shift_date) as period_start, MAX(shift_date) as period_end')
            ->first();

        if ($shiftRange?->period_start === null || $shiftRange->period_end === null) {
            throw ValidationException::withMessages([
                'user_id' => 'Schedule shifts for this account in Shift Management before creating a payroll record.',
            ]);
        }

        $request->merge([
            'period_start' => Carbon::parse($shiftRange->period_start)->toDateString(),
            'period_end' => Carbon::parse($shiftRange->period_end)->toDateString(),
        ]);
        $record = $this->validateRecord($request);
        $positionName = trim($setup['position'] ?? '') ?: 'Team member';
        $position = Position::query()->where('name', $positionName)->first();

        DB::transaction(function () use ($account, $operator, $position, $positionName, $record, $setup): void {
            $account->update([
                'position_id' => $position?->getKey(),
                'job_title' => $positionName,
                'salary_rate' => $setup['salary_rate'] ?? null,
            ]);

            PayrollRecord::create([
                ...$record,
                'net_pay' => $this->netPay($record),
                'paid_at' => $record['status'] === 'Paid' ? now() : null,
                'recorded_by' => $operator->getKey(),
            ]);
        });

        return back()->with('status', "Payroll setup and record saved for {$account->name}.");
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorizePayrollManager($request);
        $validated = $this->validateRecord($request);

        $record = PayrollRecord::create([
            ...$validated,
            'net_pay' => $this->netPay($validated),
            'paid_at' => $validated['status'] === 'Paid' ? now() : null,
            'recorded_by' => $request->user()->id,
        ]);

        return response()->json($this->serialize($record->load('user.payrollGroup')), 201);
    }

    public function update(Request $request, PayrollRecord $payrollRecord): JsonResponse
    {
        $this->authorizePayrollManager($request);
        $validated = $this->validateRecord($request, $payrollRecord);
        $payrollRecord->update([
            ...$validated,
            'net_pay' => $this->netPay($validated),
            'paid_at' => $validated['status'] === 'Paid' ? ($payrollRecord->paid_at ?? now()) : null,
        ]);

        return response()->json($this->serialize($payrollRecord->fresh()->load('user.payrollGroup')));
    }

    public function destroy(Request $request, PayrollRecord $payrollRecord): JsonResponse
    {
        $this->authorizePayrollManager($request);
        $payrollRecord->delete();

        return response()->json(['message' => 'Payroll record deleted.']);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateRecord(Request $request, ?PayrollRecord $record = null): array
    {
        $periodUnique = Rule::unique('payroll_records', 'user_id')
            ->where(fn ($query) => $query
                ->whereDate('period_start', $request->input('period_start'))
                ->whereDate('period_end', $request->input('period_end')))
            ->ignore($record?->id);

        $validated = $request->validate([
            'user_id' => [
                'required',
                Rule::exists('users', 'id')->where(fn ($query) => $query->whereIn('role', ['employee', 'staff'])),
                $periodUnique,
            ],
            'period_start' => ['required', 'date_format:Y-m-d'],
            'period_end' => ['required', 'date_format:Y-m-d', 'after_or_equal:period_start'],
            'basic_pay' => ['required', 'numeric', 'min:0', 'max:9999999999.99', 'decimal:0,2'],
            'deductions' => ['required', 'numeric', 'min:0', 'max:9999999999.99', 'decimal:0,2'],
            'phic' => ['required', 'numeric', 'min:0', 'max:9999999999.99', 'decimal:0,2'],
            'hdmf' => ['required', 'numeric', 'min:0', 'max:9999999999.99', 'decimal:0,2'],
            'status' => ['required', Rule::in(['Draft', 'Paid'])],
        ]);

        $totalDeductions = $this->minorUnits((string) $validated['deductions'])
            + $this->minorUnits((string) $validated['phic'])
            + $this->minorUnits((string) $validated['hdmf']);

        if ($totalDeductions > $this->minorUnits((string) $validated['basic_pay'])) {
            throw ValidationException::withMessages([
                'deductions' => 'Total deductions, PHIC, and HDMF cannot be greater than gross pay.',
            ]);
        }

        return $validated;
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function netPay(array $validated): string
    {
        $netPay = $this->minorUnits((string) $validated['basic_pay'])
            - $this->minorUnits((string) $validated['deductions'])
            - $this->minorUnits((string) $validated['phic'])
            - $this->minorUnits((string) $validated['hdmf']);

        return intdiv($netPay, 100).'.'.str_pad((string) ($netPay % 100), 2, '0', STR_PAD_LEFT);
    }

    private function minorUnits(string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');

        return ((int) $whole * 100) + (int) str_pad(substr($fraction, 0, 2), 2, '0');
    }

    /**
     * @return array<string, mixed>
     */
    private function serialize(PayrollRecord $record): array
    {
        return [
            'id' => $record->id,
            'employeeId' => $record->user_id,
            'name' => $record->user->name,
            'initials' => collect(preg_split('/\s+/', trim($record->user->name)))
                ->filter()
                ->map(static fn (string $part): string => strtoupper($part[0]))
                ->take(2)
                ->implode(''),
            'department' => $record->user->department ?? 'Unassigned',
            'role' => $record->user->role,
            'payrollGroup' => $record->user->payrollGroup?->name ?? 'Not assigned',
            'periodStart' => $record->period_start->toDateString(),
            'periodEnd' => $record->period_end->toDateString(),
            'basic' => $record->basic_pay,
            'deductions' => $record->deductions,
            'phic' => $record->phic,
            'hdmf' => $record->hdmf,
            'net' => $record->net_pay,
            'status' => $record->status,
        ];
    }
}
