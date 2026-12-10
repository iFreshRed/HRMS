<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\FinanceTransaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StaffFinanceTransactionController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $department = $this->accountingDepartment($request);
        $validated = $this->validateTransaction($request);
        $transaction = FinanceTransaction::create([
            ...$validated,
            'department_id' => $department->id,
            'recorded_by' => $request->user()->id,
        ]);

        return response()->json($this->serialize($transaction), 201);
    }

    public function update(Request $request, FinanceTransaction $financeTransaction): JsonResponse
    {
        $department = $this->accountingDepartment($request);
        abort_unless((int) $financeTransaction->department_id === (int) $department->id, 404);
        $financeTransaction->update($this->validateTransaction($request));

        return response()->json($this->serialize($financeTransaction->fresh()));
    }

    public function destroy(Request $request, FinanceTransaction $financeTransaction): JsonResponse
    {
        $department = $this->accountingDepartment($request);
        abort_unless((int) $financeTransaction->department_id === (int) $department->id, 404);
        $financeTransaction->delete();

        return response()->json(['message' => 'Transaction deleted.']);
    }

    private function accountingDepartment(Request $request): Department
    {
        abort_unless($request->user()?->role === 'staff', 403);

        $department = Department::query()
            ->where('staff_user_id', $request->user()->id)
            ->firstOrFail();
        abort_unless(
            mb_strtolower($department->name) === 'accounting'
                || mb_strtolower((string) $department->code) === 'acc',
            403,
        );

        return $department;
    }

    /**
     * @return array<string, mixed>
     */
    private function validateTransaction(Request $request): array
    {
        return $request->validate([
            'transaction_date' => ['required', 'date_format:Y-m-d'],
            'type' => ['required', Rule::in(['Income', 'Expense'])],
            'category' => ['required', 'string', 'max:120'],
            'payee' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999.99', 'decimal:0,2'],
            'reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::in(['Draft', 'Recorded', 'Cancelled'])],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serialize(FinanceTransaction $transaction): array
    {
        return [
            'id' => $transaction->id,
            'date' => substr((string) $transaction->getRawOriginal('transaction_date'), 0, 10),
            'type' => $transaction->type,
            'category' => $transaction->category,
            'payee' => $transaction->payee,
            'amount' => $transaction->amount,
            'reference' => $transaction->reference,
            'notes' => $transaction->notes,
            'status' => $transaction->status,
        ];
    }
}
