<?php

namespace Database\Seeders;

use App\Models\PayrollRecord;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SalaryRatePayrollRecordsSeeder extends Seeder
{
    public function run(): void
    {
        $adminId = User::query()->where('role', 'admin')->orderBy('id')->value('id');

        if ($adminId === null) {
            throw new RuntimeException('An admin account is required to record generated payroll.');
        }

        $accounts = User::query()
            ->whereIn('role', ['employee', 'staff'])
            ->whereNotNull('salary_rate')
            ->whereDoesntHave('payrollRecords')
            ->orderBy('id')
            ->get(['id', 'salary_rate']);

        $shiftRanges = DB::table('employee_shifts')
            ->whereIn('user_id', $accounts->pluck('id')->all())
            ->select('user_id')
            ->selectRaw('MIN(shift_date) as period_start, MAX(shift_date) as period_end')
            ->groupBy('user_id')
            ->get()
            ->keyBy('user_id');

        DB::transaction(function () use ($accounts, $shiftRanges, $adminId): void {
            foreach ($accounts as $account) {
                $range = $shiftRanges->get($account->id);
                $grossCents = (int) round((float) $account->salary_rate * 100);

                if ($range === null || $grossCents <= 0) {
                    continue;
                }

                $deductionsCents = random_int(0, intdiv($grossCents * 5, 100));
                $phicCents = random_int(0, intdiv($grossCents * 2, 100));
                $hdmfCents = random_int(0, intdiv($grossCents * 2, 100));
                $netCents = $grossCents - $deductionsCents - $phicCents - $hdmfCents;

                PayrollRecord::query()->create([
                    'user_id' => $account->id,
                    'period_start' => $range->period_start,
                    'period_end' => $range->period_end,
                    'basic_pay' => $this->money($grossCents),
                    'deductions' => $this->money($deductionsCents),
                    'phic' => $this->money($phicCents),
                    'hdmf' => $this->money($hdmfCents),
                    'net_pay' => $this->money($netCents),
                    'status' => 'Draft',
                    'recorded_by' => $adminId,
                ]);
            }
        });
    }

    private function money(int $cents): string
    {
        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
