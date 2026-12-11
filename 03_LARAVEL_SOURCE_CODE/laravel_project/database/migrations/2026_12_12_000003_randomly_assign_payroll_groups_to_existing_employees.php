<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $groupNames = ['Part-time', 'Probationary', 'Regular'];
            $groupIds = [];

            foreach ($groupNames as $groupName) {
                $groupId = DB::table('payroll_groups')->where('name', $groupName)->value('id');

                if ($groupId === null) {
                    $groupId = DB::table('payroll_groups')->insertGetId([
                        'name' => $groupName,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                $groupIds[] = (int) $groupId;
            }

            DB::table('users')
                ->where('role', 'employee')
                ->whereNull('payroll_group_id')
                ->orderBy('id')
                ->get(['id'])
                ->each(function (object $employee) use ($groupIds): void {
                    $payrollGroupId = $groupIds[random_int(0, count($groupIds) - 1)];

                    DB::table('users')
                        ->where('id', $employee->id)
                        ->whereNull('payroll_group_id')
                        ->update(['payroll_group_id' => $payrollGroupId]);
                });
        });
    }

    public function down(): void
    {
        // Keep assignments because they may have been changed after migration.
    }
};
