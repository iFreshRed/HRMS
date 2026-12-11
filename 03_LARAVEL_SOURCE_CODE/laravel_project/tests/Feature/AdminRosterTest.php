<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\EmployeeShift;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AdminRosterTest extends TestCase
{
    use RefreshDatabase;

    public function test_department_staff_can_manage_only_assigned_department_shifts_with_search_and_pagination(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 10, 12, 0, 0, 'Asia/Manila'));
        $staff = User::factory()->create([
            'role' => 'staff',
            'department' => 'CCS',
        ]);
        Department::query()->where('name', 'CCS')->firstOrFail()->update(['staff_user_id' => $staff->id]);
        $employee = User::factory()->create([
            'name' => 'Assigned Department Employee',
            'role' => 'employee',
            'employee_number' => 'EMP-CCS-001',
            'department' => 'CCS',
        ]);
        $otherEmployee = User::factory()->create([
            'name' => 'Other Department Employee',
            'role' => 'employee',
            'employee_number' => 'EMP-NUR-001',
            'department' => 'NURSING',
        ]);
        $firstDate = Carbon::today('Asia/Manila')->addDay();

        for ($index = 1; $index <= 31; $index++) {
            EmployeeShift::create([
                'user_id' => $employee->id,
                'shift_date' => $firstDate->copy()->addDays($index - 1)->toDateString(),
                'start_time' => '08:00',
                'end_time' => '17:00',
                'work' => 'Assigned department task '.$index,
            ]);
        }
        $otherShift = EmployeeShift::create([
            'user_id' => $otherEmployee->id,
            'shift_date' => $firstDate->toDateString(),
            'start_time' => '08:00',
            'end_time' => '17:00',
            'work' => 'Other department task',
        ]);

        $this->actingAs($staff)
            ->get(route('staff.workspace', ['section' => 'shifts'], absolute: false))
            ->assertRedirect(route('admin.roster.manage', absolute: false));

        $this->get(route('admin.roster.manage', absolute: false))
            ->assertOk()
            ->assertSee('Shift Management')
            ->assertSee('Assigned Department Employee')
            ->assertDontSee('Other Department Employee')
            ->assertSee('CCS')
            ->assertDontSee('NURSING')
            ->assertSee('Search upcoming shifts')
            ->assertSee('<nav class="roster-pagination" aria-label="Upcoming shift pages">', false)
            ->assertSee('href="'.route('admin.roster.manage', absolute: false).'"', false)
            ->assertSee('Showing 1–30 of 31 records')
            ->assertSee('page=2', false)
            ->assertDontSee('Account Management');

        $this->get(route('admin.roster.manage', [
            'search' => 'Assigned department task',
            'page' => 2,
        ], absolute: false))
            ->assertOk()
            ->assertSee('Showing 31–31 of 31 records')
            ->assertSee('Assigned department task 31')
            ->assertDontSee('Other Department Employee')
            ->assertSee('search=Assigned%20department%20task&amp;page=1', false);

        $this->get(route('admin.roster.manage', ['search' => 'Assigned department task 31'], absolute: false))
            ->assertOk()
            ->assertSee('Showing 1–1 of 1 records')
            ->assertSee('Assigned department task 31')
            ->assertDontSee('Assigned department task 30');

        $this->get(route('admin.roster.manage', ['search' => 'Other department task'], absolute: false))
            ->assertOk()
            ->assertSee('Showing 0–0 of 0 records')
            ->assertDontSee('Other Department Employee');
        $this->get(route('admin.roster.calendar', ['date' => '2026-12-10'], absolute: false))
            ->assertOk()
            ->assertSee('Assigned Department Employee')
            ->assertDontSee('Other Department Employee')
            ->assertDontSee('NURSING');

        $shiftDate = $firstDate->copy()->addDays(32)->toDateString();
        $this->from(route('admin.roster.manage', absolute: false))
            ->post(route('admin.roster.store', absolute: false), [
                'department' => 'NURSING',
                'user_id' => $otherEmployee->id,
                'work' => 'Unauthorized cross-department shift',
                'shift_date' => $shiftDate,
                'start_time' => '08:00 AM',
                'end_time' => '04:00 PM',
            ])
            ->assertRedirect(route('admin.roster.manage', absolute: false))
            ->assertSessionHasErrors('user_id');
        $this->assertDatabaseMissing('employee_shifts', ['work' => 'Unauthorized cross-department shift']);

        $this->patch(route('admin.roster.update', $otherShift, absolute: false), [])
            ->assertNotFound();
        $this->delete(route('admin.roster.destroy', $otherShift, absolute: false))
            ->assertNotFound();
        $this->assertDatabaseHas('employee_shifts', ['id' => $otherShift->id]);

        $this->post(route('admin.roster.store', absolute: false), [
            'department' => 'CCS',
            'user_id' => $employee->id,
            'work' => 'Staff assigned department shift',
            'shift_date' => $shiftDate,
            'start_time' => '08:00 AM',
            'end_time' => '04:00 PM',
        ])->assertRedirect(route('admin.roster.manage', absolute: false));

        $shift = EmployeeShift::query()->where('work', 'Staff assigned department shift')->firstOrFail();
        $this->patch(route('admin.roster.update', $shift, absolute: false), [
            'department' => 'CCS',
            'user_id' => $employee->id,
            'work' => 'Updated staff shift',
            'shift_date' => $shiftDate,
            'start_time' => '09:00 AM',
            'end_time' => '05:00 PM',
        ])->assertRedirect(route('admin.roster.manage', absolute: false));
        $this->assertSame('Updated staff shift', $shift->refresh()->work);

        $this->delete(route('admin.roster.destroy', $shift, absolute: false))
            ->assertRedirect(route('admin.roster.manage', absolute: false));
        $this->assertDatabaseMissing('employee_shifts', ['id' => $shift->id]);

        $recurringStart = $firstDate->copy()->addDays(34);
        $recurringEnd = $recurringStart->copy()->addDay();
        $this->post(route('admin.roster.recurring', absolute: false), [
            'department' => 'CCS',
            'user_id' => $employee->id,
            'start_date' => $recurringStart->toDateString(),
            'end_date' => $recurringEnd->toDateString(),
            'morning_start' => '07:00 AM',
            'morning_end' => '11:30 AM',
            'afternoon_start' => '01:00 PM',
            'afternoon_end' => '04:30 PM',
            'work' => 'Staff weekday coverage',
        ])->assertRedirect(route('admin.roster.manage', absolute: false))
            ->assertSessionHas('status', 'Monthly schedule assigned: 2 weekday shifts created.');
        $this->assertDatabaseCount('employee_shifts', 34);

        $this->get(route('admin.roster.manage', ['search' => 'Staff weekday coverage'], absolute: false))
            ->assertOk()
            ->assertSee('Showing 1–2 of 2 records')
            ->assertSee('Staff weekday coverage');
    }

    public function test_admin_can_assign_update_and_remove_an_employee_shift(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create([
            'role' => 'employee',
            'employee_number' => 'EMP-0040',
            'department' => 'CCS',
        ]);
        $shiftDate = Carbon::today('Asia/Manila')->addDay()->toDateString();

        $this->actingAs($admin)
            ->get(route('admin.roster.manage', absolute: false))
            ->assertOk()
            ->assertSee('Shift Management')
            ->assertSee($employee->name)
            ->assertSee('Assign a monthly schedule')
            ->assertSee('Schedules repeat Monday through Friday.')
            ->assertSee('Assign a single-day shift')
            ->assertSee('Department')
            ->assertSee('Work / task')
            ->assertSee('Morning work period')
            ->assertSee('Afternoon work period')
            ->assertSee('name="break_start_time"', false)
            ->assertSee('value="08:00 AM"', false)
            ->assertSee('value="04:00 PM"', false);

        $this->post(route('admin.roster.store', absolute: false), [
            'department' => 'CCS',
            'user_id' => $employee->id,
            'work' => 'Opening shift coverage',
            'shift_date' => $shiftDate,
            'start_time' => '12:00 PM',
            'end_time' => '01:00 PM',
            'notes' => 'Opening shift',
        ])->assertRedirect(route('admin.roster.manage', absolute: false));

        $shift = EmployeeShift::query()->firstOrFail();
        $this->assertDatabaseHas('employee_shifts', [
            'id' => $shift->id,
            'user_id' => $employee->id,
            'shift_date' => $shiftDate.' 00:00:00',
            'start_time' => '12:00',
            'end_time' => '13:00',
            'work' => 'Opening shift coverage',
            'notes' => 'Opening shift',
        ]);

        $this->get(route('admin.roster.manage', absolute: false))
            ->assertOk()
            ->assertSee('Opening shift coverage')
            ->assertSee('12:00 PM – 1:00 PM')
            ->assertSee('<dialog id="rosterEditDialog', false)
            ->assertSee('data-open-roster-edit=', false)
            ->assertDontSee('<details class="roster-edit">', false);

        $this->patch(route('admin.roster.update', $shift, absolute: false), [
            'department' => 'CCS',
            'user_id' => $employee->id,
            'work' => 'Updated service desk work',
            'shift_date' => $shiftDate,
            'start_time' => '09:00 AM',
            'end_time' => '05:00 PM',
            'notes' => 'Updated shift',
        ])->assertRedirect(route('admin.roster.manage', absolute: false));

        $this->assertDatabaseHas('employee_shifts', [
            'id' => $shift->id,
            'start_time' => '09:00',
            'end_time' => '17:00',
            'work' => 'Updated service desk work',
            'notes' => 'Updated shift',
        ]);

        $this->delete(route('admin.roster.destroy', $shift, absolute: false))
            ->assertRedirect(route('admin.roster.manage', absolute: false));
        $this->assertDatabaseMissing('employee_shifts', ['id' => $shift->id]);
    }

    public function test_admin_can_schedule_staff_for_their_own_attendance_clock(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $staff = User::factory()->create([
            'role' => 'staff',
            'department' => 'CCS',
        ]);
        $shiftDate = Carbon::today('Asia/Manila')->addDay()->toDateString();

        $this->actingAs($admin)
            ->postJson(route('admin.roster.store', absolute: false), [
                'department' => 'CCS',
                'user_id' => $staff->id,
                'work' => 'Department staff shift',
                'shift_date' => $shiftDate,
                'start_time' => '08:00 AM',
                'end_time' => '04:00 PM',
            ])
            ->assertCreated()
            ->assertJsonPath('user_id', $staff->id);

        $this->get(route('admin.roster.manage', absolute: false))
            ->assertOk()
            ->assertSee($staff->name)
            ->assertSee('Department staff shift');
    }

    public function test_shift_notes_are_limited_to_120_characters(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create([
            'role' => 'employee',
            'employee_number' => 'EMP-0042',
            'department' => 'CCS',
        ]);
        $shiftDate = Carbon::today('Asia/Manila')->addDay()->toDateString();
        $notesLimit = str_repeat('x', 120);
        $notesOverLimit = str_repeat('x', 121);
        $payload = [
            'department' => 'CCS',
            'user_id' => $employee->id,
            'work' => 'Opening shift coverage',
            'shift_date' => $shiftDate,
            'start_time' => '08:00 AM',
            'end_time' => '04:00 PM',
            'notes' => $notesOverLimit,
        ];

        $this->actingAs($admin)
            ->get(route('admin.roster.manage', absolute: false))
            ->assertOk()
            ->assertSee('maxlength="120"', false);

        $this->from(route('admin.roster.manage', absolute: false))
            ->post(route('admin.roster.store', absolute: false), $payload)
            ->assertRedirect(route('admin.roster.manage', absolute: false))
            ->assertSessionHasErrors('notes');
        $this->assertDatabaseCount('employee_shifts', 0);

        $payload['notes'] = $notesLimit;
        $this->post(route('admin.roster.store', absolute: false), $payload)
            ->assertRedirect(route('admin.roster.manage', absolute: false));

        $shift = EmployeeShift::query()->firstOrFail();
        $this->assertSame($notesLimit, $shift->notes);

        $payload['notes'] = $notesOverLimit;
        $this->from(route('admin.roster.manage', absolute: false))
            ->patch(route('admin.roster.update', $shift, absolute: false), $payload)
            ->assertRedirect(route('admin.roster.manage', absolute: false))
            ->assertSessionHasErrors('notes');
        $this->assertSame($notesLimit, $shift->refresh()->notes);

        $this->from(route('admin.roster.manage', absolute: false))
            ->post(route('admin.roster.recurring', absolute: false), [
                'department' => 'CCS',
                'user_id' => $employee->id,
                'start_date' => $shiftDate,
                'end_date' => $shiftDate,
                'morning_start' => '08:00 AM',
                'morning_end' => '11:30 AM',
                'afternoon_start' => '01:00 PM',
                'afternoon_end' => '04:30 PM',
                'work' => 'Regular weekday shift',
                'notes' => $notesOverLimit,
            ])
            ->assertRedirect(route('admin.roster.manage', absolute: false))
            ->assertSessionHasErrors('notes');
        $this->assertDatabaseCount('employee_shifts', 1);
    }

    public function test_admin_roster_paginates_shifts_in_pages_of_thirty_and_preserves_search(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 10, 12, 0, 0, 'Asia/Manila'));
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create([
            'role' => 'employee',
            'employee_number' => 'EMP-0041',
            'department' => 'CCS',
        ]);
        $firstDate = Carbon::today('Asia/Manila')->addDay();

        for ($index = 1; $index <= 65; $index++) {
            EmployeeShift::create([
                'user_id' => $employee->id,
                'shift_date' => $firstDate->copy()->addDays($index - 1)->toDateString(),
                'start_time' => '08:00',
                'end_time' => '17:00',
                'work' => 'Task '.$index,
            ]);
        }

        $this->actingAs($admin)
            ->get(route('admin.roster.manage', absolute: false))
            ->assertOk()
            ->assertSee('65 shifts')
            ->assertSee('Showing 1–30 of 65 records')
            ->assertSee('Task 1')
            ->assertSee('Task 30')
            ->assertDontSee('Task 31')
            ->assertSee('page=2', false);

        $this->get(route('admin.roster.manage', ['search' => 'Task', 'page' => 2], absolute: false))
            ->assertOk()
            ->assertSee('Showing 31–60 of 65 records')
            ->assertSee('Task 31')
            ->assertSee('Task 60')
            ->assertDontSee('Task 30')
            ->assertSee('search=Task', false);

        $this->get(route('admin.roster.manage', ['search' => 'Task 41'], absolute: false))
            ->assertOk()
            ->assertSee('Showing 1–1 of 1 records')
            ->assertSee('Task 41')
            ->assertDontSee('Task 40')
            ->assertDontSee('<nav class="roster-pagination"', false);
    }

    public function test_admin_can_assign_weekday_split_shifts_for_department_employees_and_staff(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 11, 10, 0, 0, 'Asia/Manila'));
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create([
            'role' => 'employee',
            'department' => 'CCS',
        ]);
        $staff = User::factory()->create([
            'role' => 'staff',
            'department' => 'CCS',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.roster.recurring', absolute: false), [
                'department' => 'CCS',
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
            ->assertRedirect(route('admin.roster.manage', absolute: false))
            ->assertSessionHas('status', 'Monthly schedule assigned: 3 weekday shifts created.');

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
                'notes' => 'Weekday team',
            ]);
        }

        $this->actingAs($admin)
            ->get(route('admin.roster.manage', absolute: false))
            ->assertOk()
            ->assertSee('<option value="'.$staff->id.'"', false);

        $this->postJson(route('admin.roster.recurring', absolute: false), [
            'department' => 'CCS',
            'user_id' => $staff->id,
            'start_date' => '2026-12-17',
            'end_date' => '2026-12-17',
            'morning_start' => '07:00 AM',
            'morning_end' => '11:30 AM',
            'afternoon_start' => '01:00 PM',
            'afternoon_end' => '04:30 PM',
            'work' => 'Staff coverage',
        ])->assertCreated()
            ->assertJsonPath('scheduled_days', 1);

        $this->assertDatabaseHas('employee_shifts', [
            'user_id' => $staff->id,
            'shift_date' => '2026-12-17',
            'work' => 'Staff coverage',
        ]);
    }

    public function test_shift_times_must_include_am_or_pm(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create(['role' => 'employee', 'department' => 'CCS']);

        $this->actingAs($admin)
            ->from(route('admin.roster.manage', absolute: false))
            ->post(route('admin.roster.store', absolute: false), [
                'department' => 'CCS',
                'user_id' => $employee->id,
                'work' => 'Reception coverage',
                'shift_date' => Carbon::today('Asia/Manila')->addDay()->toDateString(),
                'start_time' => '12:00',
                'end_time' => '01:00 PM',
            ])
            ->assertRedirect(route('admin.roster.manage', absolute: false))
            ->assertSessionHasErrors('start_time');

        $this->assertDatabaseCount('employee_shifts', 0);
    }

    public function test_admin_cannot_assign_an_employee_from_a_different_department(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create([
            'role' => 'employee',
            'department' => 'NURSING',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.roster.manage', absolute: false))
            ->post(route('admin.roster.store', absolute: false), [
                'department' => 'CCS',
                'user_id' => $employee->id,
                'work' => 'Reception coverage',
                'shift_date' => Carbon::today('Asia/Manila')->addDay()->toDateString(),
                'start_time' => '08:00 AM',
                'end_time' => '04:00 PM',
            ])
            ->assertRedirect(route('admin.roster.manage', absolute: false))
            ->assertSessionHasErrors('user_id');

        $this->assertDatabaseCount('employee_shifts', 0);
    }

    public function test_employee_only_sees_their_own_published_shifts(): void
    {
        $employee = User::factory()->create(['role' => 'employee']);
        $coworker = User::factory()->create(['role' => 'employee']);
        $shiftDate = Carbon::today('Asia/Manila')->addDay()->toDateString();

        EmployeeShift::create([
            'user_id' => $employee->id,
            'shift_date' => $shiftDate,
            'start_time' => '08:00',
            'end_time' => '16:00',
            'notes' => 'My assigned shift',
        ]);
        EmployeeShift::create([
            'user_id' => $coworker->id,
            'shift_date' => $shiftDate,
            'start_time' => '10:00',
            'end_time' => '18:00',
            'notes' => 'Coworker shift private note',
        ]);

        $this->actingAs($employee)
            ->get(route('employee.workspace', absolute: false).'#roster')
            ->assertOk()
            ->assertSee('My assigned shift')
            ->assertSee('8:00 AM')
            ->assertDontSee('Coworker shift private note');
    }

    public function test_admin_can_view_a_weekly_calendar_with_shifts_grouped_by_date(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 9, 10, 0, 0, 'Asia/Manila'));
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create([
            'name' => 'Calendar Employee',
            'role' => 'employee',
            'department' => 'CCS',
        ]);

        EmployeeShift::create([
            'user_id' => $employee->id,
            'shift_date' => '2026-12-08',
            'start_time' => '08:00',
            'end_time' => '16:00',
            'notes' => 'Tuesday shift',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.roster.calendar', ['week' => '2026-12-09'], absolute: false))
            ->assertOk()
            ->assertSee('Shift Management')
            ->assertSee('Dec 6 – Dec 12, 2026')
            ->assertSee('Calendar Employee')
            ->assertSee('8:00 AM')
            ->assertSee('Tuesday shift')
            ->assertSee('aria-label="Previous period"', false)
            ->assertSee('aria-label="Next period"', false);
    }

    public function test_weekly_roster_shows_every_employee_across_all_seven_days(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 9, 10, 0, 0, 'Asia/Manila'));
        $admin = User::factory()->create(['role' => 'admin']);
        $scheduledEmployee = User::factory()->create([
            'name' => 'Scheduled Employee',
            'role' => 'employee',
        ]);
        User::factory()->create([
            'name' => 'Unscheduled Employee',
            'role' => 'employee',
        ]);
        EmployeeShift::create([
            'user_id' => $scheduledEmployee->id,
            'shift_date' => '2026-12-08',
            'start_time' => '08:00',
            'end_time' => '16:00',
            'notes' => 'Opening shift',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.roster.calendar', ['week' => '2026-12-09'], absolute: false))
            ->assertOk()
            ->assertSee('Scheduled Employee')
            ->assertSee('Unscheduled Employee')
            ->assertSee('Sun')
            ->assertSee('Mon')
            ->assertSee('Tue')
            ->assertSee('Wed')
            ->assertSee('Thu')
            ->assertSee('Fri')
            ->assertSee('Sat')
            ->assertSee('Opening shift')
            ->assertSee('aria-label="No shift assigned"', false);
    }

    public function test_roster_can_be_searched_filtered_and_sorted(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 9, 10, 0, 0, 'Asia/Manila'));
        $admin = User::factory()->create(['role' => 'admin']);
        $amy = User::factory()->create([
            'name' => 'Amy Roster Employee',
            'role' => 'employee',
            'department' => 'CCS',
            'employee_number' => 'EMP-0091',
        ]);
        $zoe = User::factory()->create([
            'name' => 'Zoe Roster Employee',
            'role' => 'employee',
            'department' => 'CCS',
            'employee_number' => 'EMP-0092',
        ]);
        $nursing = User::factory()->create([
            'name' => 'Nora Roster Employee',
            'role' => 'employee',
            'department' => 'NURSING',
            'employee_number' => 'EMP-0093',
        ]);

        foreach ([$amy, $zoe, $nursing] as $employee) {
            EmployeeShift::create([
                'user_id' => $employee->id,
                'shift_date' => '2026-12-08',
                'start_time' => '08:00',
                'end_time' => '16:00',
            ]);
        }

        $this->actingAs($admin)
            ->get(route('admin.roster.calendar', [
                'view' => 'week',
                'date' => '2026-12-09',
                'search' => 'Roster',
                'sort' => 'department',
            ], absolute: false))
            ->assertOk()
            ->assertSee('Department')
            ->assertSee('Search by name or employee no.')
            ->assertSee('Sort by')
            ->assertSee('All departments')
            ->assertSee('value="department" selected', false)
            ->assertSee('class="secondary roster-filter-clear"', false)
            ->assertSee('>Clear</a>', false)
            ->assertSeeInOrder(['Amy Roster Employee', 'Zoe Roster Employee', 'Nora Roster Employee'])
            ->assertSee('3 assigned shifts in this view')
            ->assertSee('search=Roster', false)
            ->assertSee('sort=department', false);

        $this->get(route('admin.roster.calendar', [
            'view' => 'week',
            'date' => '2026-12-09',
            'department' => 'CCS',
            'search' => 'Roster',
            'sort' => 'name_desc',
        ], absolute: false))
            ->assertOk()
            ->assertSee('value="CCS" selected', false)
            ->assertSee('value="name_desc" selected', false)
            ->assertSeeInOrder(['Zoe Roster Employee', 'Amy Roster Employee'])
            ->assertDontSee('Nora Roster Employee')
            ->assertSee('2 assigned shifts in this view')
            ->assertSee('department=CCS', false)
            ->assertSee('search=Roster', false)
            ->assertSee('sort=name_desc', false);

        $this->get(route('admin.roster.calendar', [
            'view' => 'week',
            'date' => '2026-12-09',
            'department' => 'CCS',
            'search' => 'EMP-0092',
        ], absolute: false))
            ->assertOk()
            ->assertSee('Zoe Roster Employee')
            ->assertDontSee('Amy Roster Employee')
            ->assertDontSee('Nora Roster Employee')
            ->assertSee('1 assigned shifts in this view');
    }

    public function test_shift_management_is_the_main_workspace_and_calendar_views_remain_available(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 9, 10, 0, 0, 'Asia/Manila'));
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create([
            'name' => 'Calendar Employee',
            'role' => 'employee',
            'department' => 'CCS',
        ]);
        EmployeeShift::create([
            'user_id' => $employee->id,
            'shift_date' => '2026-12-09',
            'start_time' => '08:00',
            'end_time' => '16:00',
            'notes' => 'Wednesday shift',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.roster.index', absolute: false))
            ->assertOk()
            ->assertSee('Shift Management')
            ->assertSee('Assign a monthly schedule')
            ->assertSee('Department')
            ->assertSee('Work / task')
            ->assertSee('Calendar Employee')
            ->assertDontSee('Main Roster');

        $this->get(route('admin.roster.calendar', [
            'view' => 'week',
            'date' => '2026-12-09',
        ], absolute: false))
            ->assertOk()
            ->assertSee('Dec 6 – Dec 12, 2026')
            ->assertSee('Month')
            ->assertSee('Week')
            ->assertSee('Day')
            ->assertSee('List')
            ->assertSee('Employee roster for the selected week', false)
            ->assertSee('Calendar Employee');

        $this->get(route('admin.roster.calendar', [
            'view' => 'day',
            'date' => '2026-12-09',
        ], absolute: false))
            ->assertOk()
            ->assertSee('Wednesday, December 9, 2026')
            ->assertSee('Wednesday shift');

        $this->get(route('admin.roster.calendar', [
            'view' => 'list',
            'date' => '2026-12-09',
        ], absolute: false))
            ->assertOk()
            ->assertSee('Wednesday, December 9, 2026')
            ->assertSee('Wednesday shift');
    }

    public function test_non_admins_cannot_manage_shifts_or_assign_a_shift_to_an_admin(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create(['role' => 'employee']);
        $shiftDate = Carbon::today('Asia/Manila')->addDay()->toDateString();

        $this->actingAs($employee)
            ->get(route('admin.roster.index', absolute: false))
            ->assertForbidden();
        $this->get(route('admin.roster.manage', absolute: false))
            ->assertForbidden();
        $this->get(route('admin.roster.calendar', absolute: false))
            ->assertForbidden();

        $this->post(route('admin.roster.store', absolute: false), [
            'user_id' => $employee->id,
            'shift_date' => $shiftDate,
            'start_time' => '08:00 AM',
            'end_time' => '04:00 PM',
        ])->assertForbidden();

        $this->actingAs($admin)
            ->from(route('admin.roster.manage', absolute: false))
            ->post(route('admin.roster.store', absolute: false), [
                'department' => 'CCS',
                'user_id' => $admin->id,
                'work' => 'Reception coverage',
                'shift_date' => $shiftDate,
                'start_time' => '08:00 AM',
                'end_time' => '04:00 PM',
            ])
            ->assertRedirect(route('admin.roster.manage', absolute: false))
            ->assertSessionHasErrors('user_id');

        $this->assertDatabaseCount('employee_shifts', 0);
    }

    public function test_an_employee_cannot_receive_overlapping_shifts(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create(['role' => 'employee', 'department' => 'CCS']);
        $shiftDate = Carbon::today('Asia/Manila')->addDay()->toDateString();

        EmployeeShift::create([
            'user_id' => $employee->id,
            'shift_date' => $shiftDate,
            'start_time' => '08:00',
            'end_time' => '16:00',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.roster.manage', absolute: false))
            ->post(route('admin.roster.store', absolute: false), [
                'department' => 'CCS',
                'user_id' => $employee->id,
                'work' => 'Front desk support',
                'shift_date' => $shiftDate,
                'start_time' => '03:00 PM',
                'end_time' => '06:00 PM',
            ])
            ->assertRedirect(route('admin.roster.manage', absolute: false))
            ->assertSessionHasErrors('start_time');

        $this->assertDatabaseCount('employee_shifts', 1);
    }
}
