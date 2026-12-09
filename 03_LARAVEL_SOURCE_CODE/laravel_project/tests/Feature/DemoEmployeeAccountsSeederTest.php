<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoEmployeeAccountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class DemoEmployeeAccountsSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_employees_are_created_as_idempotent_accounts(): void
    {
        config(['employee_accounts.demo_password' => 'test-only-password']);

        $this->seed(DemoEmployeeAccountsSeeder::class);
        $this->assertDatabaseCount('users', 32);
        $this->assertDatabaseHas('users', [
            'name' => 'Mary Faith Alicaway',
            'email' => 'alicaway@gmail.com',
            'role' => 'employee',
            'employee_number' => 'EMP-0001',
            'department' => 'CUSTOMS',
        ]);

        $employee = User::query()->where('employee_number', 'EMP-0001')->firstOrFail();
        $this->assertTrue(Hash::check('test-only-password', $employee->password));

        $this->seed(DemoEmployeeAccountsSeeder::class);
        $this->assertDatabaseCount('users', 32);
    }

    public function test_seeded_employees_are_available_in_the_admin_roster_assignment_form(): void
    {
        config(['employee_accounts.demo_password' => 'test-only-password']);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->seed(DemoEmployeeAccountsSeeder::class);

        $response = $this->actingAs($admin)
            ->get(route('admin.roster.manage', absolute: false))
            ->assertOk();

        foreach (range(1, 32) as $number) {
            $response->assertSee('EMP-'.str_pad((string) $number, 4, '0', STR_PAD_LEFT), false);
        }
    }

    public function test_demo_employee_seeder_requires_an_explicit_password(): void
    {
        config(['employee_accounts.demo_password' => null]);
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Set DEMO_EMPLOYEE_PASSWORD');

        $this->seed(DemoEmployeeAccountsSeeder::class);
    }
}
