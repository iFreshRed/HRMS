<?php

namespace Tests\Feature;

use App\Models\CompanyHoliday;
use App\Models\PayrollGroup;
use App\Models\Position;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminOrganizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_manage_positions_payroll_groups_and_company_holidays(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create(['role' => 'employee']);

        $this->actingAs($admin)
            ->get(route('admin.organization.index', absolute: false))
            ->assertOk()
            ->assertSee('Organization setup')
            ->assertSee('Positions')
            ->assertSee('Payroll groups')
            ->assertSee('Company holidays')
            ->assertSee('Positions &amp; Payroll Groups', false);

        $this->post(route('admin.positions.store', absolute: false), ['name' => 'HR Officer'])
            ->assertRedirect();
        $position = Position::query()->where('name', 'HR Officer')->firstOrFail();
        $employee->update(['position_id' => $position->id, 'job_title' => $position->name]);

        $this->patch(route('admin.positions.update', $position, absolute: false), ['name' => 'People Officer'])
            ->assertRedirect();
        $this->assertDatabaseHas('users', [
            'id' => $employee->id,
            'position_id' => $position->id,
            'job_title' => 'People Officer',
        ]);

        $this->post(route('admin.payroll-groups.store', absolute: false), ['name' => 'Seasonal'])
            ->assertRedirect();
        $payrollGroup = PayrollGroup::query()->where('name', 'Seasonal')->firstOrFail();
        $this->patch(route('admin.payroll-groups.update', $payrollGroup, absolute: false), ['name' => 'Seasonal Staff'])
            ->assertRedirect();
        $payrollGroup->refresh();
        $employee->update(['payroll_group_id' => $payrollGroup->id]);
        $this->delete(route('admin.payroll-groups.destroy', $payrollGroup, absolute: false))
            ->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $employee->id, 'payroll_group_id' => null]);

        $this->post(route('admin.company-holidays.store', absolute: false), [
            'name' => 'Company Foundation Day',
            'holiday_date' => '2026-12-12',
            'type' => 'Special',
        ])->assertRedirect();
        $holiday = CompanyHoliday::query()->firstOrFail();
        $this->patch(route('admin.company-holidays.update', $holiday, absolute: false), [
            'name' => 'Company Planning Day',
            'holiday_date' => '2026-12-12',
            'type' => 'Regular',
        ])->assertRedirect();
        $holiday->refresh();
        $this->assertDatabaseHas('company_holidays', [
            'id' => $holiday->id,
            'name' => 'Company Planning Day',
            'type' => 'Regular',
        ]);
        $this->assertSame('2026-12-12', $holiday->holiday_date->toDateString());
        $this->delete(route('admin.company-holidays.destroy', $holiday, absolute: false))
            ->assertRedirect();
        $this->assertDatabaseMissing('company_holidays', ['id' => $holiday->id]);

        $this->delete(route('admin.positions.destroy', $position, absolute: false))
            ->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $employee->id, 'position_id' => null, 'job_title' => null]);
    }

    public function test_organization_management_is_admin_only_and_rejects_duplicate_holiday_names_per_date(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create(['role' => 'employee']);
        CompanyHoliday::query()->create([
            'name' => 'Company Foundation Day',
            'holiday_date' => '2026-12-12',
            'type' => 'Special',
        ]);

        $this->actingAs($employee)
            ->get(route('admin.organization.index', absolute: false))
            ->assertForbidden();

        $this->actingAs($admin)
            ->from(route('admin.organization.index', absolute: false))
            ->post(route('admin.company-holidays.store', absolute: false), [
                'name' => 'Company Foundation Day',
                'holiday_date' => '2026-12-12',
                'type' => 'Regular',
            ])
            ->assertRedirect(route('admin.organization.index', absolute: false))
            ->assertSessionHasErrors('name');

        $this->assertDatabaseCount('company_holidays', 1);
    }
}
