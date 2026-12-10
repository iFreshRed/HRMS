<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_shifts', function (Blueprint $table): void {
            $table->string('work', 160)->default('General shift')->after('end_time');
        });
    }

    public function down(): void
    {
        Schema::table('employee_shifts', function (Blueprint $table): void {
            $table->dropColumn('work');
        });
    }
};
