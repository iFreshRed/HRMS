<?php

namespace Tests\Feature;

use App\Models\EmployeeShift;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AdminRosterTest extends TestCase
{
    use RefreshDatabase;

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
            ->assertSee('Manage shifts')
            ->assertSee($employee->name)
            ->assertSee('Assign a shift')
            ->assertSee('Back to calendar')
            ->assertSee('placeholder="08:00 AM"', false)
            ->assertSee('placeholder="04:00 PM"', false);

        $this->post(route('admin.roster.store', absolute: false), [
            'user_id' => $employee->id,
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
            'notes' => 'Opening shift',
        ]);

        $this->get(route('admin.roster.manage', absolute: false))
            ->assertOk()
            ->assertSee('12:00 PM – 1:00 PM');

        $this->patch(route('admin.roster.update', $shift, absolute: false), [
            'user_id' => $employee->id,
            'shift_date' => $shiftDate,
            'start_time' => '09:00 AM',
            'end_time' => '05:00 PM',
            'notes' => 'Updated shift',
        ])->assertRedirect(route('admin.roster.manage', absolute: false));

        $this->assertDatabaseHas('employee_shifts', [
            'id' => $shift->id,
            'start_time' => '09:00',
            'end_time' => '17:00',
            'notes' => 'Updated shift',
        ]);

        $this->delete(route('admin.roster.destroy', $shift, absolute: false))
            ->assertRedirect(route('admin.roster.manage', absolute: false));
        $this->assertDatabaseMissing('employee_shifts', ['id' => $shift->id]);
    }

    public function test_shift_times_must_include_am_or_pm(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create(['role' => 'employee']);

        $this->actingAs($admin)
            ->from(route('admin.roster.manage', absolute: false))
            ->post(route('admin.roster.store', absolute: false), [
                'user_id' => $employee->id,
                'shift_date' => Carbon::today('Asia/Manila')->addDay()->toDateString(),
                'start_time' => '12:00',
                'end_time' => '01:00 PM',
            ])
            ->assertRedirect(route('admin.roster.manage', absolute: false))
            ->assertSessionHasErrors('start_time');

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
            ->assertSee('Roster / Shifts')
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

    public function test_roster_workspace_opens_month_view_and_supports_other_calendar_views(): void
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
            ->assertSee('Main Roster')
            ->assertSee('December 2026')
            ->assertSee('Month')
            ->assertSee('Week')
            ->assertSee('Day')
            ->assertSee('List')
            ->assertSee('Calendar Employee')
            ->assertSee('8:00 AM');

        $this->get(route('admin.roster.calendar', [
            'view' => 'week',
            'date' => '2026-12-09',
        ], absolute: false))
            ->assertOk()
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
                'user_id' => $admin->id,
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
        $employee = User::factory()->create(['role' => 'employee']);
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
                'user_id' => $employee->id,
                'shift_date' => $shiftDate,
                'start_time' => '03:00 PM',
                'end_time' => '06:00 PM',
            ])
            ->assertRedirect(route('admin.roster.manage', absolute: false))
            ->assertSessionHasErrors('start_time');

        $this->assertDatabaseCount('employee_shifts', 1);
    }
}
