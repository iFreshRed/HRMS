<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Department;
use Illuminate\Http\Request;

trait AuthorizesPayrollManagement
{
    private function authorizePayrollManager(Request $request): ?Department
    {
        $user = $request->user();
        abort_unless($user, 403);

        if ($user->role === 'admin') {
            return null;
        }

        abort_unless($user->role === 'staff', 403);
        $department = Department::query()
            ->where('staff_user_id', $user->id)
            ->firstOrFail();
        abort_unless(
            mb_strtolower($department->name) === 'accounting'
                || mb_strtolower((string) $department->code) === 'acc',
            403,
        );

        return $department;
    }
}
