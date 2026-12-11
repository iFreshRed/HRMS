<?php

namespace Tests\Feature;

use App\Models\EmployeeShift;
use App\Models\PayrollRecord;
use App\Models\User;
use Database\Seeders\SalaryRatePayrollRecordsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalaryRatePayrollRecordsSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_idempotent_draft_records_from_salary_rates_and_shift_ranges(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create([
            'role' => 'employee',
            'salary_rate' => '42000.00',
        ]);
        $staff = User::factory()->create([
            'role' => 'staff',
            'salary_rate' => '35000.00',
        ]);
        $withoutShifts = User::factory()->create([
            'role' => 'employee',
            'salary_rate' => '30000.00',
        ]);

        foreach ([
            [$employee, '2026-08-04'],
            [$employee, '2027-05-21'],
            [$staff, '2026-09-01'],
            [$staff, '2027-04-30'],
        ] as [$account, $date]) {
            EmployeeShift::query()->create([
                'user_id' => $account->id,
                'shift_date' => $date,
                'start_time' => '08:00',
                'end_time' => '17:00',
                'work' => 'Scheduled work',
            ]);
        }

        $seeder = app(SalaryRatePayrollRecordsSeeder::class);
        $seeder->run();
        $this->assertDatabaseCount('payroll_records', 2);

        $employeeRecord = PayrollRecord::query()->where('user_id', $employee->id)->firstOrFail();
        $this->assertSame('2026-08-04', $employeeRecord->period_start->toDateString());
        $this->assertSame('2027-05-21', $employeeRecord->period_end->toDateString());
        $this->assertSame('42000.00', $employeeRecord->basic_pay);
        $this->assertSame('Draft', $employeeRecord->status);
        $this->assertSame($admin->id, $employeeRecord->recorded_by);

        $grossCents = 4_200_000;
        $deductionsCents = (int) round((float) $employeeRecord->deductions * 100);
        $phicCents = (int) round((float) $employeeRecord->phic * 100);
        $hdmfCents = (int) round((float) $employeeRecord->hdmf * 100);
        $netCents = (int) round((float) $employeeRecord->net_pay * 100);

        $this->assertGreaterThanOrEqual(0, $deductionsCents);
        $this->assertLessThanOrEqual((int) ($grossCents * 0.05), $deductionsCents);
        $this->assertLessThanOrEqual((int) ($grossCents * 0.02), $phicCents);
        $this->assertLessThanOrEqual((int) ($grossCents * 0.02), $hdmfCents);
        $this->assertSame($grossCents - $deductionsCents - $phicCents - $hdmfCents, $netCents);

        $seeder->run();

        $this->assertDatabaseCount('payroll_records', 2);
        $this->assertDatabaseMissing('payroll_records', ['user_id' => $withoutShifts->id]);
    }
}
