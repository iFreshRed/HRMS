<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\PayrollGroup;
use App\Models\User;
use App\Services\ProfileNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminDepartmentController extends Controller
{
    public function store(Request $request, ProfileNotificationService $profileNotifications): JsonResponse
    {
        $this->authorizeAdmin($request);
        $validated = $this->validateDepartment($request);
        $this->ensureUniqueName($validated['name']);
        $this->ensureUniqueCode($validated['code'] ?? null);
        $staff = $this->validateStaff($validated['staff_user_id']);
        $notifyPromotion = $staff->role === 'employee';

        $department = DB::transaction(function () use ($validated, $staff, $notifyPromotion, $profileNotifications): Department {
            $staff->update([
                'role' => 'staff',
                'department' => $validated['name'],
                'payroll_group_id' => $this->regularPayrollGroupId(),
            ]);

            $department = Department::create($validated);

            if ($notifyPromotion) {
                $profileNotifications->notifyDepartmentStaffPromotion($staff, $department);
            }

            return $department;
        });

        return response()->json($this->serialize($department), 201);
    }

    public function update(Request $request, Department $department, ProfileNotificationService $profileNotifications): JsonResponse
    {
        $this->authorizeAdmin($request);
        $validated = $this->validateDepartment($request, $department);
        $this->ensureUniqueName($validated['name'], $department);
        $this->ensureUniqueCode($validated['code'] ?? null, $department);
        $staff = $this->validateStaff($validated['staff_user_id'], $department);
        $notifyPromotion = $staff->role === 'employee';

        DB::transaction(function () use ($department, $validated, $staff, $notifyPromotion, $profileNotifications): void {
            $oldName = $department->name;
            $oldStaffId = $department->staff_user_id;
            $department->update($validated);

            if ($oldName !== $department->name) {
                DB::table('users')->where('department', $oldName)->update([
                    'department' => $department->name,
                    'updated_at' => now(),
                ]);
            }

            if ($oldStaffId && (int) $oldStaffId !== (int) $staff->id) {
                User::query()->whereKey($oldStaffId)->update([
                    'role' => 'employee',
                    'updated_at' => now(),
                ]);
            }

            $staff->update([
                'role' => 'staff',
                'department' => $department->name,
                'payroll_group_id' => $this->regularPayrollGroupId(),
            ]);

            if ($notifyPromotion) {
                $profileNotifications->notifyDepartmentStaffPromotion($staff, $department);
            }
        });

        return response()->json($this->serialize($department->fresh()));
    }

    public function destroy(Request $request, Department $department): JsonResponse
    {
        $this->authorizeAdmin($request);

        if ($department->staff_user_id || $department->employees()->exists()) {
            throw ValidationException::withMessages([
                'department' => 'Reassign this department’s employees before deleting it.',
            ]);
        }

        $department->delete();

        return response()->json(['message' => 'Department deleted.']);
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()->role === 'admin', 403);
    }

    private function regularPayrollGroupId(): int
    {
        return (int) PayrollGroup::query()->firstOrCreate(['name' => 'Regular'])->getKey();
    }

    /**
     * @return array<string, mixed>
     */
    private function validateDepartment(Request $request, ?Department $department = null): array
    {
        $codeRule = Rule::unique('departments', 'code')->ignore($department?->id);

        return $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'code' => ['nullable', 'string', 'max:12', $codeRule],
            'description' => ['nullable', 'string', 'max:1000'],
            'staff_user_id' => ['required', 'integer', Rule::exists('users', 'id')],
            'status' => ['required', Rule::in(['Active', 'Inactive'])],
            'color' => ['required', Rule::in(['mint', 'sand', 'lavender'])],
        ]);
    }

    private function ensureUniqueName(string $name, ?Department $department = null): void
    {
        $exists = Department::query()
            ->whereRaw('LOWER(name) = ?', [mb_strtolower(trim($name))])
            ->when($department, fn ($query) => $query->whereKeyNot($department->getKey()))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'name' => 'A department with this name already exists.',
            ]);
        }
    }

    private function ensureUniqueCode(?string $code, ?Department $department = null): void
    {
        if (! $code) {
            return;
        }

        $exists = Department::query()
            ->whereRaw('LOWER(code) = ?', [mb_strtolower(trim($code))])
            ->when($department, fn ($query) => $query->whereKeyNot($department->getKey()))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'code' => 'A department with this code already exists.',
            ]);
        }
    }

    private function validateStaff(int $staffUserId, ?Department $department = null): User
    {
        $staff = User::query()->findOrFail($staffUserId);
        $currentStaffId = $department?->staff_user_id;

        if ($staff->role !== 'employee' && (int) $staff->id !== (int) $currentStaffId) {
            throw ValidationException::withMessages([
                'staff_user_id' => 'Choose an employee account that is not already department staff.',
            ]);
        }

        return $staff;
    }

    /**
     * @return array<string, mixed>
     */
    private function serialize(Department $department): array
    {
        return [
            'id' => $department->id,
            'name' => $department->name,
            'code' => $department->code,
            'description' => $department->description,
            'lead' => $department->staffUser?->name ?: 'Staff required',
            'staff_user_id' => $department->staff_user_id,
            'staff_name' => $department->staffUser?->name,
            'status' => $department->status,
            'color' => $department->color,
            'count' => $department->employees()->whereIn('role', ['employee', 'staff'])->count(),
        ];
    }
}
