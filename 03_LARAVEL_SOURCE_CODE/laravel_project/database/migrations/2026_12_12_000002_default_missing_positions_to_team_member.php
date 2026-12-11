<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->whereIn('role', ['employee', 'staff'])
            ->whereNull('position_id')
            ->where(function ($query): void {
                $query->whereNull('job_title')
                    ->orWhereRaw("TRIM(job_title) = ''");
            })
            ->update(['job_title' => 'Team member']);
    }

    public function down(): void
    {
        // Keep the backfilled title because it may have been edited after migration.
    }
};
