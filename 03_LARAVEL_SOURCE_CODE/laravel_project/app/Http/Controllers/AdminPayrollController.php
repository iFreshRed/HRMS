<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\PayrollRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminPayrollController extends Controller
{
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

        return response()->json($this->serialize($record->load('user')), 201);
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

        return response()->json($this->serialize($payrollRecord->fresh()->load('user')));
    }

    public function destroy(Request $request, PayrollRecord $payrollRecord): JsonResponse
    {
        $this->authorizePayrollManager($request);
        $payrollRecord->delete();

        return response()->json(['message' => 'Payroll record deleted.']);
    }

    private function authorizePayrollManager(Request $request): void
    {
        $user = $request->user();
        abort_unless($user, 403);

        if ($user->role === 'admin') {
            return;
        }

        abort_unless($user->role === 'staff', 403);
        $department = Department::query()
            ->where('staff_user_id', $user->id)
            ->firstOrFail();
        abort_unless(
            mb_strtolower($department->name) === 'accounting'
                || mb_strtolower((string) $department->code) === 'acc',
            403,
        );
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
