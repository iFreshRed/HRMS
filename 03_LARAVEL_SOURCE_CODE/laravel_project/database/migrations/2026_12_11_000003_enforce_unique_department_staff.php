<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $hasUniqueStaffAssignment = collect(Schema::getIndexes('departments'))
            ->contains(static fn (array $index): bool => $index['unique']
                && $index['columns'] === ['staff_user_id']);

        if (! $hasUniqueStaffAssignment) {
            Schema::table('departments', function (Blueprint $table) {
                $table->unique('staff_user_id');
            });
        }
    }

    public function down(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            $table->dropUnique(['staff_user_id']);
        });
    }
};
