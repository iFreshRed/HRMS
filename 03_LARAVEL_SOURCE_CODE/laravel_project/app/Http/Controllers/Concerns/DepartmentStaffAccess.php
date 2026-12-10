<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Department;
use App\Models\User;
use Illuminate\Http\Request;

trait DepartmentStaffAccess
{
    private function authorizeAdminOrStaff(Request $request): ?Department
    {
        if ($request->user()?->role === 'admin') {
            return null;
        }

        abort_unless($request->user()?->role === 'staff', 403);

        return Department::query()
            ->where('staff_user_id', $request->user()->id)
            ->firstOrFail();
    }

    private function ensureDepartmentUser(?Department $department, User $user): void
    {
        if (! $department) {
            return;
        }

        abort_unless(
            $user->role === 'employee'
                && $user->department === $department->name,
            404,
        );
    }
}
