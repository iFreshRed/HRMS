<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\EmployeeDocument;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmployeeDocumentController extends Controller
{
    public function index(Request $request, User $employee): View
    {
        $workspaceDepartment = $this->authorizeManager($request, $employee);
        $actor = $request->user();
        $isHumanResourcesStaff = $workspaceDepartment !== null
            && (
                mb_strtolower(trim((string) $workspaceDepartment->getAttribute('name'))) === 'human resources'
                || mb_strtolower(trim((string) $workspaceDepartment->getAttribute('code'))) === 'hr'
            );
        $isDepartmentStaff = $actor->role === 'staff' && ! $isHumanResourcesStaff;

        return view('employee-documents.manage', [
            'employee' => $employee,
            'documents' => $employee->documents()->with('uploader:id,name')->latest()->get(),
            'workspaceDepartment' => $workspaceDepartment,
            'workspaceBaseUrl' => $actor->role === 'staff'
                ? route('staff.workspace', absolute: false)
                : route('dashboard', absolute: false),
            'activeSection' => $isDepartmentStaff
                ? 'employees'
                : 'account-management',
            'backUrl' => $isDepartmentStaff
                ? route('staff.workspace', ['section' => 'employees'], absolute: false)
                : route('admin.account-management.index', absolute: false),
            'backLabel' => $isDepartmentStaff ? 'Back to department employees' : 'Back to account management',
        ]);
    }

    public function store(Request $request, User $employee): RedirectResponse
    {
        $this->authorizeManager($request, $employee);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'category' => ['nullable', 'string', 'max:80'],
            'document' => ['required', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'min:1', 'max:10240'],
        ]);

        $file = $validated['document'];
        $diskName = (string) config('filesystems.employee_documents_disk', 'local');
        $path = $file->store("employee-documents/{$employee->getKey()}", [
            'disk' => $diskName,
            'visibility' => 'private',
        ]);
        if (! \is_string($path) || $path === '') {
            abort(500, 'The employee document could not be stored.');
        }

        $fileSize = $file->getSize();
        if (! \is_int($fileSize)) {
            abort(500, 'The uploaded document size could not be determined.');
        }

        EmployeeDocument::query()->create([
            'employee_id' => $employee->getKey(),
            'uploaded_by' => $request->user()->getKey(),
            'title' => trim($validated['title']),
            'category' => isset($validated['category']) ? trim($validated['category']) : null,
            'original_name' => mb_substr(
                basename(str_replace('\\', '/', $file->getClientOriginalName())),
                0,
                255,
            ),
            'file_path' => $path,
            'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
            'file_size' => $fileSize,
        ]);

        return redirect()->back()->with('status', 'Employee document uploaded.');
    }

    public function download(Request $request, EmployeeDocument $document): StreamedResponse
    {
        $actor = $request->user();
        if ($actor->role === 'employee') {
            abort_unless((int) $document->getAttribute('employee_id') === (int) $actor->getKey(), 404);
        } else {
            $this->authorizeManager($request, $document->employee()->firstOrFail());
        }

        $disk = Storage::disk((string) config('filesystems.employee_documents_disk', 'local'));
        $path = (string) $document->getAttribute('file_path');
        abort_unless($disk->exists($path), 404);

        return $disk->download(
            $path,
            (string) $document->getAttribute('original_name'),
            ['Content-Type' => (string) $document->getAttribute('mime_type')],
        );
    }

    public function destroy(Request $request, EmployeeDocument $document): RedirectResponse
    {
        $this->authorizeManager($request, $document->employee()->firstOrFail());

        $disk = Storage::disk((string) config('filesystems.employee_documents_disk', 'local'));
        if (! $disk->delete((string) $document->getAttribute('file_path'))) {
            abort(500, 'The employee document file could not be deleted.');
        }

        if (! $document->delete()) {
            abort(500, 'The employee document record could not be deleted.');
        }

        return redirect()->back()->with('status', 'Employee document deleted.');
    }

    private function authorizeManager(Request $request, User $employee): ?Department
    {
        $actor = $request->user();
        abort_unless(\in_array($actor->role, ['admin', 'staff'], true), 403);
        abort_unless($employee->role === 'employee', 404);

        if ($actor->role === 'admin') {
            return null;
        }

        $department = Department::query()
            ->where('staff_user_id', $actor->getKey())
            ->first();
        abort_unless($department !== null, 403);

        $departmentName = (string) $department->getAttribute('name');
        $departmentCode = (string) $department->getAttribute('code');
        $isHumanResourcesStaff = mb_strtolower(trim($departmentName)) === 'human resources'
            || mb_strtolower(trim($departmentCode)) === 'hr';

        if (! $isHumanResourcesStaff) {
            abort_unless($employee->getAttribute('department') === $departmentName, 404);
        }

        return $department;
    }
}