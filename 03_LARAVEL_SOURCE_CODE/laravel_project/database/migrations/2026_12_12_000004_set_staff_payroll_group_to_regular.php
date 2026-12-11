<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $payrollGroupId = DB::table('payroll_groups')->where('name', 'Regular')->value('id');

            if ($payrollGroupId === null) {
                $payrollGroupId = DB::table('payroll_groups')->insertGetId([
                    'name' => 'Regular',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('users')
                ->where('role', 'staff')
                ->update(['payroll_group_id' => $payrollGroupId]);
        });
    }

    public function down(): void
    {
        // Keep assignments because they may have been changed after migration.
    }
};
