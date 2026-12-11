<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeLeaveRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_leave_request_is_visible_to_assigned_department_staff_and_admin(): void
    {
        $staff = User::factory()->create([
            'role' => 'staff',
            'department' => 'CCS',
        ]);
        Department::query()
            ->where('name', 'CCS')
            ->firstOrFail()
            ->update(['staff_user_id' => $staff->id]);
        $employee = User::factory()->create([
            'name' => 'Employee Requester',
            'role' => 'employee',
            'department' => 'CCS',
        ]);
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($employee)
            ->post(route('employee.leave-requests.store', absolute: false), [
                'intent' => 'submit',
                'leave_type' => 'Vacation',
                'start_date' => '2026-12-10',
                'end_date' => '2026-12-12',
                'reason' => 'Family event.',
            ]);

        $response->assertRedirect(route('employee.workspace', absolute: false).'#leave-request')
            ->assertSessionHas('status', 'leave-request-submitted');

        $this->assertDatabaseHas('leave_requests', [
            'user_id' => $employee->id,
            'leave_type' => 'Vacation',
            'days_requested' => 3,
            'status' => 'Pending',
            'reason' => 'Family event.',
        ]);
        $this->assertSame(
            'New leave request',
            $staff->notifications()->firstOrFail()->data['title'],
        );
        $this->assertSame(
            'New leave request',
            $admin->notifications()->firstOrFail()->data['title'],
        );

        $this->actingAs($staff)
            ->get(route('staff.workspace', ['section' => 'leave-requests'], absolute: false))
            ->assertOk()
            ->assertSee('Employee Requester')
            ->assertSee('Family event.');

        $this->actingAs($admin)
            ->get(route('dashboard', absolute: false))
            ->assertOk()
            ->assertSee('Employee Requester')
            ->assertSee('Family event.')
            ->assertSee('\\u0022department\\u0022:\\u0022CCS\\u0022', false);
    }

    public function test_employee_leave_history_only_shows_their_own_requests(): void
    {
        $employee = User::factory()->create(['role' => 'employee']);
        $otherEmployee = User::factory()->create(['role' => 'employee']);
        $employee->leaveRequests()->create($this->leaveRequestAttributes('My request'));
        $otherEmployee->leaveRequests()->create($this->leaveRequestAttributes('Another employee request'));

        $this->actingAs($employee)
            ->get(route('employee.workspace', absolute: false))
            ->assertOk()
            ->assertSee('Create request')
            ->assertSee('<dialog', false)
            ->assertSee('data-open-leave-dialog', false)
            ->assertSee('data-cancel-leave-request', false)
            ->assertSee('Save draft')
            ->assertSee('Send')
            ->assertDontSee('Send to admin')
            ->assertSee('My request')
            ->assertDontSee('Another employee request');
    }

    public function test_end_date_must_not_be_before_start_date(): void
    {
        $employee = User::factory()->create(['role' => 'employee']);

        $this->actingAs($employee)
            ->from(route('employee.workspace', absolute: false))
            ->followingRedirects()
            ->post(route('employee.leave-requests.store', absolute: false), [
                'intent' => 'submit',
                'leave_type' => 'Vacation',
                'start_date' => '2026-12-12',
                'end_date' => '2026-12-10',
                'reason' => 'Family event.',
            ])
            ->assertOk()
            ->assertSee('data-open-on-load="true"', false)
            ->assertSee('field-error', false);

        $this->assertDatabaseCount('leave_requests', 0);
    }

    public function test_employee_can_save_and_update_a_partial_draft(): void
    {
        $employee = User::factory()->create(['role' => 'employee']);

        $this->actingAs($employee)
            ->post(route('employee.leave-requests.store', absolute: false), [
                'intent' => 'draft',
                'leave_type' => 'Vacation',
                'reason' => 'Need time off for a family event.',
            ])
            ->assertRedirect(route('employee.workspace', absolute: false).'#leave-request')
            ->assertSessionHas('status', 'leave-draft-saved');

        $draft = $employee->leaveRequests()->firstOrFail();
        $this->assertSame('Draft', $draft->status);
        $this->assertNull($draft->start_date);
        $this->assertNull($draft->days_requested);

        $this->actingAs($employee)
            ->get(route('employee.workspace', absolute: false))
            ->assertOk()
            ->assertSee('Continue draft')
            ->assertSee('Need time off for a family event.');

        $this->actingAs($employee)
            ->post(route('employee.leave-requests.store', absolute: false), [
                'intent' => 'draft',
                'draft_id' => $draft->id,
                'leave_type' => 'Vacation',
                'start_date' => '2026-12-10',
                'reason' => 'Updated family event details.',
            ])
            ->assertRedirect(route('employee.workspace', absolute: false).'#leave-request')
            ->assertSessionHas('status', 'leave-draft-saved');

        $this->assertDatabaseCount('leave_requests', 1);
        $this->assertDatabaseHas('leave_requests', [
            'id' => $draft->id,
            'end_date' => null,
            'days_requested' => null,
            'reason' => 'Updated family event details.',
            'status' => 'Draft',
        ]);
        $this->assertSame('2026-12-10', $draft->refresh()->start_date->toDateString());
    }

    public function test_employee_can_submit_a_saved_draft_to_admin_without_creating_a_second_request(): void
    {
        $employee = User::factory()->create([
            'name' => 'Draft Submitting Employee',
            'role' => 'employee',
        ]);
        $draft = $employee->leaveRequests()->create([
            'leave_type' => 'Vacation',
            'reason' => 'Family event.',
            'status' => 'Draft',
        ]);

        $this->actingAs($employee)
            ->post(route('employee.leave-requests.store', absolute: false), [
                'intent' => 'submit',
                'draft_id' => $draft->id,
                'leave_type' => 'Vacation',
                'start_date' => '2026-12-10',
                'end_date' => '2026-12-12',
                'reason' => 'Family event.',
            ])
            ->assertRedirect(route('employee.workspace', absolute: false).'#leave-request')
            ->assertSessionHas('status', 'leave-request-submitted');

        $this->assertDatabaseCount('leave_requests', 1);
        $this->assertDatabaseHas('leave_requests', [
            'id' => $draft->id,
            'days_requested' => 3,
            'status' => 'Pending',
        ]);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->get(route('dashboard', absolute: false))
            ->assertOk()
            ->assertSee('Draft Submitting Employee')
            ->assertSee('Family event.');
    }

    public function test_employee_cannot_update_another_employees_draft(): void
    {
        $employee = User::factory()->create(['role' => 'employee']);
        $otherEmployee = User::factory()->create(['role' => 'employee']);
        $draft = $otherEmployee->leaveRequests()->create([
            'leave_type' => 'Vacation',
            'reason' => 'Private draft.',
            'status' => 'Draft',
        ]);

        $this->actingAs($employee)
            ->post(route('employee.leave-requests.store', absolute: false), [
                'intent' => 'draft',
                'draft_id' => $draft->id,
                'reason' => 'Attempted update.',
            ])
            ->assertNotFound();

        $this->assertSame('Private draft.', $draft->refresh()->reason);
    }

    public function test_empty_draft_is_rejected_and_drafts_are_hidden_from_admin_review(): void
    {
        $employee = User::factory()->create(['role' => 'employee']);

        $this->actingAs($employee)
            ->from(route('employee.workspace', absolute: false))
            ->post(route('employee.leave-requests.store', absolute: false), [
                'intent' => 'draft',
            ])
            ->assertRedirect(route('employee.workspace', absolute: false))
            ->assertSessionHasErrors('reason');

        $employee->leaveRequests()->create([
            'leave_type' => 'Vacation',
            'reason' => 'Saved but not submitted.',
            'status' => 'Draft',
        ]);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->get(route('dashboard', absolute: false))
            ->assertOk()
            ->assertDontSee('Saved but not submitted.');
    }

    public function test_admin_can_approve_a_pending_employee_request(): void
    {
        $employee = User::factory()->create(['role' => 'employee']);
        $leaveRequest = $employee->leaveRequests()->create($this->leaveRequestAttributes('Approval test'));
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->patchJson(route('admin.leave-requests.update', $leaveRequest, absolute: false), [
                'status' => 'Approved',
            ])
            ->assertOk()
            ->assertJson(['status' => 'Approved']);

        $this->assertDatabaseHas('leave_requests', [
            'id' => $leaveRequest->id,
            'status' => 'Approved',
            'reviewed_by' => $admin->id,
        ]);
        $this->assertSame(
            'Leave request Approved',
            $employee->notifications()->firstOrFail()->data['title'],
        );
    }

    public function test_employee_cannot_review_a_leave_request(): void
    {
        $employee = User::factory()->create(['role' => 'employee']);
        $leaveRequest = $employee->leaveRequests()->create($this->leaveRequestAttributes('Protected request'));

        $this->actingAs($employee)
            ->patchJson(route('admin.leave-requests.update', $leaveRequest, absolute: false), [
                'status' => 'Approved',
            ])
            ->assertForbidden();

        $this->assertSame('Pending', $leaveRequest->refresh()->status);
    }

    public function test_reviewed_request_cannot_be_changed_again(): void
    {
        $employee = User::factory()->create(['role' => 'employee']);
        $leaveRequest = $employee->leaveRequests()->create([
            ...$this->leaveRequestAttributes('Already reviewed'),
            'status' => 'Rejected',
        ]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->patchJson(route('admin.leave-requests.update', $leaveRequest, absolute: false), [
                'status' => 'Approved',
            ])
            ->assertConflict();

        $this->assertSame('Rejected', $leaveRequest->refresh()->status);
    }

    /**
     * @return array<string, mixed>
     */
    private function leaveRequestAttributes(string $reason): array
    {
        return [
            'leave_type' => 'Vacation',
            'start_date' => '2026-12-10',
            'end_date' => '2026-12-12',
            'days_requested' => 3,
            'reason' => $reason,
            'status' => 'Pending',
        ];
    }
}
