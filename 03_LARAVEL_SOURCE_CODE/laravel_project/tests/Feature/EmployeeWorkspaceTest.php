<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\CompanyHoliday;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class EmployeeWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_login_redirects_to_the_employee_workspace(): void
    {
        $employee = User::factory()->unverified()->create(['role' => 'employee']);

        $this->get(route('dashboard', absolute: false))
            ->assertRedirect(route('login', absolute: false));

        $response = $this->post(route('login', absolute: false), [
            'email' => $employee->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($employee);
        $response->assertRedirect(route('employee.workspace', absolute: false));

        $this->get(route('employee.workspace', absolute: false))
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Email not verified');
    }

    public function test_employee_accounts_are_redirected_to_their_workspace(): void
    {
        $employee = User::factory()->create([
            'role' => 'employee',
            'employee_number' => 'EMP-1001',
        ]);

        $this->actingAs($employee)
            ->get(route('home', absolute: false))
            ->assertRedirect(route('employee.workspace', absolute: false));
    }

    public function test_employee_workspace_only_shows_employee_sections(): void
    {
        $employee = User::factory()->create([
            'role' => 'employee',
            'employee_number' => 'EMP-1002',
        ]);

        $response = $this->actingAs($employee)
            ->get(route('employee.workspace', absolute: false));

        $response->assertOk()
            ->assertSee('data-section="dashboard"', false)
            ->assertSee('js/count-up.js', false)
            ->assertSee('Profile')
            ->assertSee('My Shifts')
            ->assertSee('Documents / Payslips')
            ->assertSee('Leave Request')
            ->assertSee('Edit profile')
            ->assertSee('Email verified')
            ->assertSee('employee-account-avatar', false)
            ->assertSee('Upcoming shifts')
            ->assertDontSee('View shifts')
            ->assertDontSee('Request leave')
            ->assertSee('data-count-up', false)
            ->assertSee('Pending leave')
            ->assertSee('Saved drafts')
            ->assertSee('Attendance records')
            ->assertDontSee('Positions &amp; Payroll Groups', false)
            ->assertSee('Add your birthday in Edit profile')
            ->assertSee('EMP-1002')
            ->assertDontSee('Payroll Records')
            ->assertDontSee('Sample leave balance only');
    }

    public function test_employee_profile_name_shows_their_birthday_in_a_cloud_tooltip(): void
    {
        $employee = User::factory()->create([
            'name' => 'Current Employee',
            'role' => 'employee',
            'date_of_birth' => '1998-02-14',
        ]);

        $this->actingAs($employee)
            ->get(route('employee.workspace', absolute: false))
            ->assertOk()
            ->assertSee('aria-describedby="employeeBirthdayTooltip"', false)
            ->assertSee('id="employeeBirthdayTooltip" role="tooltip"', false)
            ->assertSee('Current Employee')
            ->assertSee('February 14')
            ->assertDontSee('February 14, 1998');
    }

    public function test_employee_calendar_lists_upcoming_coworker_birthdays_with_a_hover_date(): void
    {
        $employee = User::factory()->create([
            'name' => 'Current Employee',
            'role' => 'employee',
        ]);
        $birthday = Carbon::today()->addDays(10);
        $birthDate = Carbon::create(2000, $birthday->month, $birthday->day)->toDateString();

        User::factory()->create([
            'name' => 'Birthday Coworker',
            'role' => 'employee',
            'date_of_birth' => $birthDate,
        ]);

        $this->actingAs($employee)
            ->get(route('employee.workspace', absolute: false))
            ->assertOk()
            ->assertSee('Calendar')
            ->assertSee('Upcoming holidays')
            ->assertSee('Upcoming birthdays')
            ->assertSee('Birthday Coworker')
            ->assertSee('title="Birthday: '.$birthday->format('F j').'"', false)
            ->assertSee($birthday->format('M j'))
            ->assertSee($birthday->toDateString());
    }

    public function test_employee_calendar_lists_upcoming_philippine_holidays(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 9));
        $employee = User::factory()->create(['role' => 'employee']);

        $this->actingAs($employee)
            ->get(route('employee.workspace', absolute: false))
            ->assertOk()
            ->assertSee('Christmas Day')
            ->assertSee('Rizal Day')
            ->assertSee("New Year's Day")
            ->assertSee('Maundy Thursday')
            ->assertSee('Good Friday')
            ->assertSee('datetime="2026-12-25"', false)
            ->assertSee('datetime="2026-12-30"', false)
            ->assertSee('datetime="2027-01-01"', false)
            ->assertSee('datetime="2027-03-25"', false)
            ->assertSee('datetime="2027-03-26"', false)
            ->assertDontSee('datetime="2026-12-08"', false);
    }

    public function test_company_holidays_are_shown_in_the_employee_list_and_calendar(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 1, 12, 0, 0, 'Asia/Manila'));
        $employee = User::factory()->create(['role' => 'employee']);
        CompanyHoliday::query()->create([
            'name' => 'Company Foundation Day',
            'holiday_date' => '2026-12-12',
            'type' => 'Special',
        ]);

        $this->actingAs($employee)
            ->get(route('employee.workspace', absolute: false))
            ->assertOk()
            ->assertSee('National &amp; company', false)
            ->assertSee('Company Foundation Day')
            ->assertSee('Dec 12 · Company')
            ->assertSee('2026-12-12');
    }

    public function test_employee_profile_edit_page_links_back_to_employee_profile(): void
    {
        $employee = User::factory()->create(['role' => 'employee']);

        $this->actingAs($employee)
            ->get(route('profile.edit', absolute: false))
            ->assertOk()
            ->assertSee('Back to profile')
            ->assertSee(route('employee.workspace', absolute: false).'#profile', false);
    }

    public function test_employee_cannot_open_admin_dashboard(): void
    {
        $employee = User::factory()->create(['role' => 'employee']);

        $this->actingAs($employee)
            ->get(route('dashboard', absolute: false))
            ->assertForbidden();
    }

    public function test_admin_cannot_open_employee_workspace(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('employee.workspace', absolute: false))
            ->assertForbidden();
    }
}
