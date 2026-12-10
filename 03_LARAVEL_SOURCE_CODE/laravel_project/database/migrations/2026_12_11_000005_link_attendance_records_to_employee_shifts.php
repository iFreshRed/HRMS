<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendance_records', function (Blueprint $table): void {
            $table->dropUnique('attendance_records_user_id_attendance_date_unique');
            $table->foreignId('employee_shift_id')
                ->nullable()
                ->after('user_id')
                ->constrained('employee_shifts')
                ->nullOnDelete();
            $table->unique('employee_shift_id');
            $table->index(['user_id', 'attendance_date']);
        });
    }

    public function down(): void
    {
        Schema::table('attendance_records', function (Blueprint $table): void {
            $table->dropUnique('attendance_records_employee_shift_id_unique');
            $table->dropIndex('attendance_records_user_id_attendance_date_index');
            $table->dropForeign(['employee_shift_id']);
            $table->dropColumn('employee_shift_id');
            $table->unique(['user_id', 'attendance_date']);
        });
    }
};
