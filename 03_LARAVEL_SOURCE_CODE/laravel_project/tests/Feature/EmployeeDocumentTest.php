<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\EmployeeDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EmployeeDocumentTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_share_a_private_document_with_an_employee(): void
    {
        Storage::fake('employee-documents-test');
        config()->set('filesystems.employee_documents_disk', 'employee-documents-test');

        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create(['role' => 'employee']);

        $this->actingAs($admin)
            ->from(route('employees.documents.index', $employee, absolute: false))
            ->post(route('employees.documents.store', $employee, absolute: false), [
                'title' => 'Employment contract',
                'category' => 'Contract',
                'document' => UploadedFile::fake()->create('employment-contract.pdf', 500, 'application/pdf'),
            ])
            ->assertRedirect(route('employees.documents.index', $employee, absolute: false))
            ->assertSessionHas('status', 'Employee document uploaded.');

        $document = EmployeeDocument::query()->firstOrFail();
        Storage::disk('employee-documents-test')->assertExists($document->file_path);
        $this->assertSame($employee->id, $document->employee_id);
        $this->assertSame($admin->id, $document->uploaded_by);

        $this->actingAs($employee)
            ->get(route('employee.workspace', absolute: false))
            ->assertOk()
            ->assertSee('Employment contract')
            ->assertSee('employment-contract.pdf')
            ->assertSee(route('employee-documents.download', $document, absolute: false), false);

        $this->get(route('employee-documents.download', $document, absolute: false))
            ->assertOk();

        $this->actingAs($admin)
            ->delete(route('employee-documents.destroy', $document, absolute: false))
            ->assertRedirect(route('employees.documents.index', $employee, absolute: false));

        $this->assertDatabaseMissing('employee_documents', ['id' => $document->id]);
        Storage::disk('employee-documents-test')->assertMissing($document->file_path);
    }

    public function test_staff_can_manage_documents_only_for_employees_in_their_department(): void
    {
        $staff = User::factory()->create([
            'role' => 'staff',
            'department' => 'CCS',
        ]);
        Department::query()->where('name', 'CCS')->firstOrFail()->update(['staff_user_id' => $staff->id]);
        $employee = User::factory()->create([
            'role' => 'employee',
            'department' => 'CCS',
        ]);
        $otherEmployee = User::factory()->create([
            'role' => 'employee',
            'department' => 'NURSING',
        ]);

        $this->actingAs($staff)
            ->get(route('employees.documents.index', $employee, absolute: false))
            ->assertOk()
            ->assertSee('Upload a document');

        $this->get(route('employees.documents.index', $otherEmployee, absolute: false))
            ->assertNotFound();

        $this->post(route('employees.documents.store', $otherEmployee, absolute: false), [
            'title' => 'Unauthorized document',
            'document' => UploadedFile::fake()->create('unauthorized.pdf', 100, 'application/pdf'),
        ])->assertNotFound();

        $this->assertDatabaseMissing('employee_documents', ['title' => 'Unauthorized document']);
    }

    public function test_human_resources_staff_can_manage_documents_for_any_department(): void
    {
        $staff = User::factory()->create([
            'role' => 'staff',
            'department' => 'HUMAN RESOURCES',
        ]);
        Department::query()->create([
            'name' => 'HUMAN RESOURCES',
            'code' => 'HR',
            'staff_user_id' => $staff->id,
        ]);
        $employee = User::factory()->create([
            'role' => 'employee',
            'department' => 'NURSING',
        ]);

        $this->actingAs($staff)
            ->get(route('employees.documents.index', $employee, absolute: false))
            ->assertOk()
            ->assertSee($employee->name);
    }

    public function test_document_upload_rejects_unsupported_and_oversized_files(): void
    {
        Storage::fake('employee-documents-test');
        config()->set('filesystems.employee_documents_disk', 'employee-documents-test');

        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create(['role' => 'employee']);

        $this->actingAs($admin)
            ->from(route('employees.documents.index', $employee, absolute: false))
            ->post(route('employees.documents.store', $employee, absolute: false), [
                'title' => 'Unsupported file',
                'document' => UploadedFile::fake()->create('malware.exe', 100, 'application/octet-stream'),
            ])
            ->assertSessionHasErrors('document');

        $this->from(route('employees.documents.index', $employee, absolute: false))
            ->post(route('employees.documents.store', $employee, absolute: false), [
                'title' => 'Oversized file',
                'document' => UploadedFile::fake()->create('oversized.pdf', 10241, 'application/pdf'),
            ])
            ->assertSessionHasErrors('document');

        $this->assertDatabaseCount('employee_documents', 0);
    }

    public function test_employee_documents_are_not_visible_to_other_employees(): void
    {
        Storage::fake('employee-documents-test');
        config()->set('filesystems.employee_documents_disk', 'employee-documents-test');

        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create(['role' => 'employee']);
        $otherEmployee = User::factory()->create(['role' => 'employee']);

        $this->actingAs($admin)
            ->post(route('employees.documents.store', $employee, absolute: false), [
                'title' => 'Private contract',
                'document' => UploadedFile::fake()->create('private-contract.pdf', 100, 'application/pdf'),
            ])->assertRedirect();
        $document = EmployeeDocument::query()->firstOrFail();

        $this->actingAs($otherEmployee)
            ->get(route('employee-documents.download', $document, absolute: false))
            ->assertNotFound();
    }
}
