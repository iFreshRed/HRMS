<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\EmployeeShift;
use App\Models\FinanceTransaction;
use App\Models\PayrollGroup;
use App\Models\PayrollRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DepartmentStaffWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_must_choose_an_employee_when_creating_a_department_and_promotes_them_to_staff(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create(['role' => 'employee', 'department' => 'CCS']);

        $this->actingAs($admin)
            ->postJson(route('admin.departments.store', absolute: false), [
                'name' => 'Operations',
                'code' => 'OPS',
                'status' => 'Active',
                'color' => 'mint',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('staff_user_id');

        $this->postJson(route('admin.departments.store', absolute: false), [
            'name' => 'Operations',
            'code' => 'OPS',
            'status' => 'Active',
            'color' => 'mint',
            'staff_user_id' => $employee->id,
        ])
            ->assertCreated()
            ->assertJsonPath('staff_user_id', $employee->id)
            ->assertJsonPath('lead', $employee->name);

        $this->assertDatabaseHas('users', [
            'id' => $employee->id,
            'role' => 'staff',
            'department' => 'Operations',
            'payroll_group_id' => PayrollGroup::query()->where('name', 'Regular')->value('id'),
        ]);
        $this->assertDatabaseHas('departments', [
            'name' => 'Operations',
            'staff_user_id' => $employee->id,
        ]);
        $promotionNotification = $employee->notifications()->firstOrFail();
        $this->assertSame('Promotion to department staff', $promotionNotification->data['title']);
        $this->assertSame(
            'You have been promoted by the Admin. Congratulations, you are now the department staff.',
            $promotionNotification->data['message'],
        );
        $this->assertSame('promotion', $promotionNotification->data['category']);
        $this->assertNull($promotionNotification->read_at);

        $this->actingAs($admin)
            ->get(route('dashboard', absolute: false))
            ->assertOk()
            ->assertSee('peopleSphereDepartmentStaffCandidates', false);

        $employee->refresh();
        $this->actingAs($employee)
            ->get(route('home', absolute: false))
            ->assertRedirect(route('staff.workspace', absolute: false));
        $this->get(route('profile.show', absolute: false))
            ->assertOk()
            ->assertSee($promotionNotification->data['message']);
    }

    public function test_reassigning_a_department_to_an_employee_sends_one_promotion_notification(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $currentStaff = User::factory()->create([
            'role' => 'staff',
            'department' => 'Operations',
        ]);
        $employee = User::factory()->create(['role' => 'employee']);
        $department = Department::query()->create([
            'name' => 'Operations',
            'code' => 'OPS',
            'staff_user_id' => $currentStaff->id,
            'status' => 'Active',
            'color' => 'mint',
        ]);
        $payload = [
            'name' => 'Operations',
            'code' => 'OPS',
            'description' => '',
            'staff_user_id' => $employee->id,
            'status' => 'Active',
            'color' => 'mint',
        ];

        $this->actingAs($admin)
            ->patchJson(route('admin.departments.update', $department, absolute: false), $payload)
            ->assertOk()
            ->assertJsonPath('staff_user_id', $employee->id);

        $this->assertSame(1, $employee->notifications()->count());
        $this->assertSame(0, $currentStaff->notifications()->count());
        $this->assertDatabaseHas('users', ['id' => $employee->id, 'role' => 'staff']);
        $this->assertDatabaseHas('users', ['id' => $currentStaff->id, 'role' => 'employee']);

        $this->patchJson(route('admin.departments.update', $department, absolute: false), $payload)
            ->assertOk();
        $this->assertSame(1, $employee->notifications()->count());
    }

    public function test_staff_workspace_and_actions_are_limited_to_the_assigned_department(): void
    {
        $staff = $this->createStaffFor('CCS');
        $employee = User::factory()->create(['role' => 'employee', 'department' => 'CCS']);
        $otherEmployee = User::factory()->create(['role' => 'employee', 'department' => 'NURSING']);
        $ownLeave = $employee->leaveRequests()->create([
            'leave_type' => 'Vacation',
            'start_date' => '2026-12-15',
            'end_date' => '2026-12-16',
            'days_requested' => 2,
            'reason' => 'Family event',
            'status' => 'Pending',
        ]);
        $otherLeave = $otherEmployee->leaveRequests()->create([
            'leave_type' => 'Sick leave',
            'start_date' => '2026-12-15',
            'end_date' => '2026-12-15',
            'days_requested' => 1,
            'reason' => 'Medical appointment',
            'status' => 'Pending',
        ]);

        $this->actingAs($staff)
            ->get(route('staff.workspace', absolute: false))
            ->assertOk()
            ->assertSee('CCS Dashboard')
            ->assertSee('Dashboard')
            ->assertSee('href="'.route('profile.show', absolute: false).'"', false)
            ->assertSee('Upcoming shifts')
            ->assertSee('js/count-up.js', false)
            ->assertSee('data-count-up', false)
            ->assertDontSee('Plan a shift')
            ->assertDontSee('View employees')
            ->assertSee('Pending leave')
            ->assertSee('Recent attendance')
            ->assertSee('Create a schedule')
            ->assertSee('No attendance activity yet')
            ->assertSee($employee->name)
            ->assertDontSee($otherEmployee->name);

        $this->get(route('profile.show', absolute: false))
            ->assertOk()
            ->assertSee('<span class="account-role-badge" data-role="staff">Staff</span>', false);

        $this->get(route('staff.workspace', ['section' => 'employees'], absolute: false))
            ->assertOk()
            ->assertSee('Department employees')
            ->assertSee('data-filter-submit', false)
            ->assertSee('data-filter-clear', false)
            ->assertSee('data-open-department-transfer', false)
            ->assertSee('data-employee-id="'.$employee->id.'"', false)
            ->assertSee($employee->name)
            ->assertDontSee($otherEmployee->name);

        $this->get(route('staff.workspace', ['section' => 'leave-requests'], absolute: false))
            ->assertOk()
            ->assertSee('Family event')
            ->assertDontSee('Medical appointment');

        $this->get(route('staff.workspace', ['section' => 'shifts'], absolute: false))
            ->assertRedirect(route('admin.roster.manage', absolute: false));

        $this->patchJson(route('admin.leave-requests.update', $ownLeave, absolute: false), [
            'status' => 'Approved',
        ])->assertOk()->assertJsonPath('status', 'Approved');

        $this->patchJson(route('admin.leave-requests.update', $otherLeave, absolute: false), [
            'status' => 'Rejected',
        ])->assertNotFound();

        $this->postJson(route('admin.attendance.store', absolute: false), [
            'user_id' => $employee->id,
            'attendance_date' => '2026-12-09',
            'time_in' => '08:00',
            'time_out' => '17:00',
            'status' => 'Present',
        ])->assertCreated();

        $this->get(route('staff.workspace', ['section' => 'attendance'], absolute: false))
            ->assertOk()
            ->assertSee('Filter attendance from date')
            ->assertSee('Filter attendance by employee')
            ->assertSee('Filter attendance by status')
            ->assertSee('data-date="2026-12-09"', false);

        $this->postJson(route('admin.attendance.store', absolute: false), [
            'user_id' => $otherEmployee->id,
            'attendance_date' => '2026-12-09',
            'status' => 'Present',
        ])->assertUnprocessable()->assertJsonValidationErrors('user_id');

        $this->postJson(route('admin.roster.store', absolute: false), [
            'department' => 'CCS',
            'user_id' => $employee->id,
            'work' => 'Department opening coverage',
            'shift_date' => Carbon::tomorrow('Asia/Manila')->toDateString(),
            'start_time' => '08:00 AM',
            'end_time' => '05:00 PM',
            'notes' => 'Opening shift',
        ])->assertCreated()
            ->assertJsonPath('work', 'Department opening coverage');

        $this->postJson(route('admin.roster.store', absolute: false), [
            'department' => 'NURSING',
            'user_id' => $otherEmployee->id,
            'work' => 'Department closing coverage',
            'shift_date' => Carbon::tomorrow('Asia/Manila')->toDateString(),
            'start_time' => '08:00 AM',
            'end_time' => '05:00 PM',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('user_id');

        $this->get(route('dashboard', absolute: false))->assertForbidden();
    }

    public function test_staff_can_transfer_only_employees_in_their_assigned_department(): void
    {
        $staff = $this->createStaffFor('CCS');
        $employee = User::factory()->create([
            'role' => 'employee',
            'department' => 'CCS',
        ]);
        $otherEmployee = User::factory()->create([
            'role' => 'employee',
            'department' => 'NURSING',
        ]);

        $this->actingAs($staff)
            ->from(route('staff.workspace', ['section' => 'employees'], absolute: false))
            ->patch(route('employees.department.update', $employee, absolute: false), [
                'department' => 'NURSING',
            ])
            ->assertRedirect(route('staff.workspace', ['section' => 'employees'], absolute: false))
            ->assertSessionHas('status', "{$employee->name} was transferred to NURSING.");

        $this->assertDatabaseHas('users', [
            'id' => $employee->id,
            'department' => 'NURSING',
        ]);

        $this->patch(route('employees.department.update', $otherEmployee, absolute: false), [
            'department' => 'CCS',
        ])->assertNotFound();

        $this->assertDatabaseHas('users', [
            'id' => $otherEmployee->id,
            'department' => 'NURSING',
        ]);
    }

    public function test_staff_reports_show_only_data_for_the_assigned_department(): void
    {
        $staff = $this->createStaffFor('CCS');
        $employee = User::factory()->create([
            'role' => 'employee',
            'department' => 'CCS',
            'hire_date' => '2026-11-05',
            'contact_number' => '555-0142',
        ]);
        $otherEmployee = User::factory()->create([
            'role' => 'employee',
            'department' => 'NURSING',
        ]);
        $employee->attendanceRecords()->create([
            'attendance_date' => '2026-12-09',
            'time_in' => '08:00',
            'time_out' => '17:00',
            'status' => 'Present',
        ]);
        $employee->leaveRequests()->create([
            'leave_type' => 'Vacation',
            'start_date' => '2026-12-15',
            'end_date' => '2026-12-16',
            'days_requested' => 2,
            'reason' => 'Department report leave reason',
            'status' => 'Pending',
        ]);

        $this->actingAs($staff)
            ->get(route('staff.workspace', ['section' => 'reports'], absolute: false))
            ->assertOk()
            ->assertSee('Reports for CCS')
            ->assertSee('Employee masterlist')
            ->assertSee('Attendance summary')
            ->assertSee('Leave summary')
            ->assertSee('Department headcount')
            ->assertSee('New hires and exits')
            ->assertSee('Contact number')
            ->assertSee('data-staff-report-action="export"', false)
            ->assertSee($employee->name)
            ->assertSee('555-0142')
            ->assertSee('Department report leave reason')
            ->assertDontSee($otherEmployee->name)
            ->assertDontSee('Payroll summary');

        $this->actingAs($otherEmployee)
            ->get(route('staff.workspace', ['section' => 'reports'], absolute: false))
            ->assertForbidden();
    }

    public function test_staff_can_assign_split_weekday_shifts_for_a_selected_date_range(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 11, 10, 0, 0, 'Asia/Manila'));
        $staff = $this->createStaffFor('CCS');
        $employee = User::factory()->create([
            'role' => 'employee',
            'department' => 'CCS',
        ]);

        $this->actingAs($staff)
            ->postJson(route('staff.shift-schedules.store', absolute: false), [
                'user_id' => $employee->id,
                'start_date' => '2026-12-12',
                'end_date' => '2026-12-16',
                'morning_start' => '07:00 AM',
                'morning_end' => '11:30 AM',
                'afternoon_start' => '01:00 PM',
                'afternoon_end' => '04:30 PM',
                'work' => 'Front desk coverage',
                'notes' => 'Weekday team',
            ])
            ->assertCreated()
            ->assertJsonPath('scheduled_days', 3);

        $this->assertDatabaseCount('employee_shifts', 3);
        foreach (['2026-12-14', '2026-12-15', '2026-12-16'] as $date) {
            $this->assertDatabaseHas('employee_shifts', [
                'user_id' => $employee->id,
                'shift_date' => $date,
                'start_time' => '07:00',
                'break_start_time' => '11:30',
                'break_end_time' => '13:00',
                'end_time' => '16:30',
                'work' => 'Front desk coverage',
            ]);
        }

        $this->actingAs($staff)
            ->get(route('admin.roster.manage', absolute: false))
            ->assertOk()
            ->assertSee('Assign monthly schedule')
            ->assertSee('Morning work period')
            ->assertSee('Afternoon work period')
            ->assertSee('7:00 AM – 11:30 AM · 1:00 PM – 4:30 PM');

        $this->get(route('staff.workspace', absolute: false))
            ->assertOk()
            ->assertSee($employee->name)
            ->assertSee('Front desk coverage')
            ->assertSee('7:00 AM – 11:30 AM · 1:00 PM – 4:30 PM');
    }

    public function test_assigned_department_staff_is_not_available_for_shift_assignment(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 11, 10, 0, 0, 'Asia/Manila'));
        $staff = $this->createStaffFor('CCS');
        $employee = User::factory()->create([
            'role' => 'employee',
            'department' => 'CCS',
        ]);

        $this->actingAs($staff)
            ->get(route('admin.roster.manage', absolute: false))
            ->assertOk()
            ->assertSee('<option value="'.$employee->id.'" data-department="CCS"', false)
            ->assertDontSee('<option value="'.$staff->id.'">'.$staff->name.'</option>', false);

        $this->postJson(route('staff.shift-schedules.store', absolute: false), [
            'user_id' => $staff->id,
            'start_date' => '2026-12-14',
            'end_date' => '2026-12-14',
            'morning_start' => '07:00 AM',
            'morning_end' => '11:30 AM',
            'afternoon_start' => '01:00 PM',
            'afternoon_end' => '04:30 PM',
            'work' => 'Staff coverage',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('user_id');

        $this->postJson(route('admin.roster.store', absolute: false), [
            'user_id' => $staff->id,
            'shift_date' => '2026-12-15',
            'start_time' => '08:00 AM',
            'end_time' => '12:00 PM',
            'work' => 'Single-day staff coverage',
        ])->assertUnprocessable()->assertJsonValidationErrors('user_id');
    }

    public function test_dashboard_upcoming_shifts_view_all_dialog_lists_every_upcoming_assignment(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 10, 9, 0, 0, 'Asia/Manila'));
        $staff = $this->createStaffFor('CCS');
        $employee = User::factory()->create(['role' => 'employee', 'department' => 'CCS']);

        for ($day = 1; $day <= 6; $day++) {
            EmployeeShift::create([
                'user_id' => $employee->id,
                'shift_date' => Carbon::today('Asia/Manila')->addDays($day)->toDateString(),
                'start_time' => '07:00',
                'end_time' => '11:30',
                'work' => $day === 6 ? 'Sixth upcoming assignment' : 'Department assignment '.$day,
            ]);
        }

        $this->actingAs($staff)
            ->get(route('staff.workspace', absolute: false))
            ->assertOk()
            ->assertSee('data-open-upcoming-shifts', false)
            ->assertSee('id="staffUpcomingShiftsDialog"', false)
            ->assertSee('Sixth upcoming assignment');
    }

    public function test_recurring_shift_assignment_allows_a_shift_during_the_midday_break(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 11, 10, 0, 0, 'Asia/Manila'));
        $staff = $this->createStaffFor('CCS');
        $employee = User::factory()->create([
            'role' => 'employee',
            'department' => 'CCS',
        ]);
        EmployeeShift::create([
            'user_id' => $employee->id,
            'shift_date' => '2026-12-14',
            'start_time' => '11:30',
            'end_time' => '13:00',
            'work' => 'Lunch coverage',
        ]);

        $this->actingAs($staff)
            ->postJson(route('staff.shift-schedules.store', absolute: false), [
                'user_id' => $employee->id,
                'start_date' => '2026-12-14',
                'end_date' => '2026-12-14',
                'morning_start' => '07:00 AM',
                'morning_end' => '11:30 AM',
                'afternoon_start' => '01:00 PM',
                'afternoon_end' => '04:30 PM',
                'work' => 'Front desk coverage',
            ])
            ->assertCreated()
            ->assertJsonPath('scheduled_days', 1);

        $this->assertDatabaseCount('employee_shifts', 2);
    }

    public function test_recurring_shift_assignment_rejects_conflicts_without_saving_partial_days(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 11, 10, 0, 0, 'Asia/Manila'));
        $staff = $this->createStaffFor('CCS');
        $employee = User::factory()->create([
            'role' => 'employee',
            'department' => 'CCS',
        ]);
        EmployeeShift::create([
            'user_id' => $employee->id,
            'shift_date' => '2026-12-15',
            'start_time' => '08:00',
            'end_time' => '09:00',
            'work' => 'Existing assignment',
        ]);

        $this->actingAs($staff)
            ->postJson(route('staff.shift-schedules.store', absolute: false), [
                'user_id' => $employee->id,
                'start_date' => '2026-12-14',
                'end_date' => '2026-12-16',
                'morning_start' => '07:00 AM',
                'morning_end' => '11:30 AM',
                'afternoon_start' => '01:00 PM',
                'afternoon_end' => '04:30 PM',
                'work' => 'Front desk coverage',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('start_date');

        $this->assertDatabaseCount('employee_shifts', 1);
        $this->assertDatabaseMissing('employee_shifts', [
            'user_id' => $employee->id,
            'shift_date' => '2026-12-14',
            'work' => 'Front desk coverage',
        ]);
    }

    public function test_accounting_staff_can_manage_transactions_but_other_department_staff_cannot(): void
    {
        $accountingStaff = $this->createStaffFor('ACCOUNTING');
        $otherStaff = $this->createStaffFor('CCS');

        $this->actingAs($accountingStaff)
            ->postJson(route('staff.finance-transactions.store', absolute: false), [
                'transaction_date' => '2026-12-09',
                'type' => 'Expense',
                'category' => 'Supplies',
                'payee' => 'Office Depot',
                'amount' => '1250.50',
                'reference' => 'INV-204',
                'notes' => 'Printer paper',
                'status' => 'Recorded',
            ])
            ->assertCreated()
            ->assertJsonPath('type', 'Expense')
            ->assertJsonPath('amount', '1250.50');

        $this->get(route('staff.workspace', ['section' => 'transactions'], absolute: false))
            ->assertOk()
            ->assertSee('Financial transactions')
            ->assertSee('Office Depot');

        $this->get(route('staff.workspace', absolute: false))
            ->assertOk()
            ->assertSee('Recent transactions')
            ->assertSee('data-open-recent-transactions', false)
            ->assertSee('id="staffRecentTransactionsDialog"', false)
            ->assertSee('Office Depot');

        $transaction = FinanceTransaction::query()->firstOrFail();
        $this->assertDatabaseHas('finance_transactions', [
            'id' => $transaction->id,
            'department_id' => Department::query()->where('name', 'ACCOUNTING')->value('id'),
            'recorded_by' => $accountingStaff->id,
        ]);

        $this->patchJson(route('staff.finance-transactions.update', $transaction, absolute: false), [
            'transaction_date' => '2026-12-10',
            'type' => 'Income',
            'category' => 'Fees',
            'payee' => 'Student',
            'amount' => '2000.00',
            'reference' => 'RCPT-5',
            'notes' => null,
            'status' => 'Draft',
        ])->assertOk()->assertJsonPath('type', 'Income');

        $this->actingAs($otherStaff)
            ->get(route('staff.workspace', absolute: false))
            ->assertOk()
            ->assertDontSee('Financial transactions')
            ->assertDontSee('Office Depot')
            ->assertDontSee('Recent transactions');
        $this->get(route('staff.workspace', ['section' => 'transactions'], absolute: false))
            ->assertNotFound();
        $this->postJson(route('staff.finance-transactions.store', absolute: false), [
            'transaction_date' => '2026-12-09',
            'type' => 'Income',
            'category' => 'Fees',
            'payee' => 'Student',
            'amount' => '100.00',
            'status' => 'Recorded',
        ])->assertForbidden();
        $this->deleteJson(route('staff.finance-transactions.destroy', $transaction, absolute: false))
            ->assertForbidden();

        $this->actingAs($accountingStaff)
            ->deleteJson(route('staff.finance-transactions.destroy', $transaction, absolute: false))
            ->assertOk();
        $this->assertDatabaseMissing('finance_transactions', ['id' => $transaction->id]);
    }

    public function test_accounting_staff_can_manage_company_wide_payroll_while_other_department_staff_cannot(): void
    {
        $accountingStaff = $this->createStaffFor('ACCOUNTING');
        $otherStaff = $this->createStaffFor('CCS');
        $employee = User::factory()->create([
            'role' => 'employee',
            'department' => 'NURSING',
        ]);
        $payrollPayload = [
            'user_id' => $employee->id,
            'period_start' => '2026-12-01',
            'period_end' => '2026-12-15',
            'basic_pay' => '12500.00',
            'deductions' => '1750.00',
            'phic' => '0.00',
            'hdmf' => '0.00',
            'status' => 'Draft',
        ];

        $this->actingAs($accountingStaff)
            ->postJson(route('staff.payroll.store', absolute: false), $payrollPayload)
            ->assertCreated()
            ->assertJsonPath('name', $employee->name)
            ->assertJsonPath('net', '10750.00');

        $record = PayrollRecord::query()->firstOrFail();
        $this->get(route('staff.workspace', ['section' => 'payroll'], absolute: false))
            ->assertOk()
            ->assertSee('Payroll management')
            ->assertSee('Company-wide')
            ->assertSee($employee->name)
            ->assertSee('NURSING')
            ->assertSee('Gross pay (PHP)')
            ->assertSee('name="phic"', false)
            ->assertSee('name="hdmf"', false)
            ->assertSee('data-filter-attribute="employeeId" data-filter-match="exact"', false)
            ->assertSee('₱10,750.00');

        $this->actingAs($otherStaff)
            ->get(route('staff.workspace', ['section' => 'payroll'], absolute: false))
            ->assertNotFound();
        $this->postJson(route('staff.payroll.store', absolute: false), $payrollPayload)
            ->assertForbidden();
        $this->patchJson(route('staff.payroll.update', $record, absolute: false), $payrollPayload)
            ->assertForbidden();
        $this->deleteJson(route('staff.payroll.destroy', $record, absolute: false))
            ->assertForbidden();
        $this->assertDatabaseHas('payroll_records', ['id' => $record->id, 'status' => 'Draft']);

        $this->actingAs($accountingStaff)
            ->patchJson(route('staff.payroll.update', $record, absolute: false), [
                ...$payrollPayload,
                'status' => 'Paid',
            ])
            ->assertOk()
            ->assertJsonPath('status', 'Paid');
        $this->deleteJson(route('staff.payroll.destroy', $record, absolute: false))
            ->assertOk();

        $this->assertDatabaseMissing('payroll_records', ['id' => $record->id]);
    }

    public function test_all_department_staff_can_view_only_their_own_paid_payslips(): void
    {
        $staff = $this->createStaffFor('CCS');
        $staff->update(['name' => 'Own Staff']);
        $otherStaff = $this->createStaffFor('NURSING');

        PayrollRecord::query()->create([
            'user_id' => $staff->id,
            'period_start' => '2026-12-01',
            'period_end' => '2026-12-15',
            'basic_pay' => '12500.00',
            'deductions' => '1750.00',
            'phic' => '250.00',
            'hdmf' => '100.00',
            'net_pay' => '10400.00',
            'status' => 'Paid',
        ]);
        PayrollRecord::query()->create([
            'user_id' => $staff->id,
            'period_start' => '2026-12-16',
            'period_end' => '2026-12-31',
            'basic_pay' => '99000.00',
            'deductions' => '0.00',
            'phic' => '0.00',
            'hdmf' => '0.00',
            'net_pay' => '99000.00',
            'status' => 'Draft',
        ]);
        PayrollRecord::query()->create([
            'user_id' => $otherStaff->id,
            'period_start' => '2026-12-01',
            'period_end' => '2026-12-15',
            'basic_pay' => '30000.00',
            'deductions' => '0.00',
            'phic' => '0.00',
            'hdmf' => '0.00',
            'net_pay' => '30000.00',
            'status' => 'Paid',
        ]);

        $this->actingAs($staff)
            ->get(route('staff.workspace', ['section' => 'payslips'], absolute: false))
            ->assertOk()
            ->assertSee('CCS Payslips')
            ->assertSee('data-section="payslips"', false)
            ->assertSee('My Payslips')
            ->assertSee('<th>Employee</th>', false)
            ->assertSee('<th>Status</th>', false)
            ->assertSee('Own Staff')
            ->assertSee('CCS')
            ->assertSee('₱12,500.00')
            ->assertSee('₱10,400.00')
            ->assertSee('Paid')
            ->assertDontSee('<th>Actions</th>', false)
            ->assertDontSee('data-action="edit-payroll"', false)
            ->assertDontSee('data-action="delete-payroll"', false)
            ->assertDontSee('₱99,000.00')
            ->assertDontSee('₱30,000.00');
    }

    public function test_accounting_dashboard_transactions_view_all_dialog_lists_every_record(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 10, 9, 0, 0, 'Asia/Manila'));
        $staff = $this->createStaffFor('ACCOUNTING');
        $departmentId = Department::query()->where('name', 'ACCOUNTING')->value('id');

        for ($day = 1; $day <= 6; $day++) {
            FinanceTransaction::create([
                'department_id' => $departmentId,
                'recorded_by' => $staff->id,
                'transaction_date' => Carbon::today('Asia/Manila')->addDays($day)->toDateString(),
                'type' => 'Income',
                'category' => $day === 6 ? 'Sixth dashboard transaction' : 'Department income '.$day,
                'payee' => 'Department client',
                'amount' => '100.00',
                'status' => 'Recorded',
            ]);
        }

        $this->actingAs($staff)
            ->get(route('staff.workspace', absolute: false))
            ->assertOk()
            ->assertSee('data-open-recent-transactions', false)
            ->assertSee('Sixth dashboard transaction');
    }

    private function createStaffFor(string $departmentName): User
    {
        $staff = User::factory()->create([
            'role' => 'staff',
            'department' => $departmentName,
        ]);
        Department::query()
            ->where('name', $departmentName)
            ->firstOrFail()
            ->update(['staff_user_id' => $staff->id]);

        return $staff;
    }
}
