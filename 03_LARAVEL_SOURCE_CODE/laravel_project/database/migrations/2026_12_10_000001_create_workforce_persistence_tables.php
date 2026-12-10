<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('job_title')->nullable();
            $table->string('employment_status')->default('Active');
            $table->date('hire_date')->nullable();
        });

        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('code', 12)->nullable()->unique();
            $table->text('description')->nullable();
            $table->string('lead_name')->nullable();
            $table->string('status')->default('Active');
            $table->string('color', 16)->default('mint');
            $table->timestamps();
        });

        $departmentNames = collect(config('departments.list', []))
            ->merge(DB::table('users')->whereNotNull('department')->distinct()->pluck('department'))
            ->map(static fn (string $name): string => trim($name))
            ->filter()
            ->unique()
            ->values();

        foreach ($departmentNames as $name) {
            DB::table('departments')->insertOrIgnore([
                'name' => $name,
                'description' => 'Academic department',
                'status' => 'Active',
                'color' => 'mint',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Schema::create('attendance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('attendance_date');
            $table->time('time_in')->nullable();
            $table->time('time_out')->nullable();
            $table->string('status')->default('Present');
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'attendance_date']);
        });

        Schema::create('payroll_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('period_start');
            $table->date('period_end');
            $table->decimal('basic_pay', 12, 2);
            $table->decimal('deductions', 12, 2)->default(0);
            $table->decimal('net_pay', 12, 2);
            $table->string('status')->default('Draft');
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'period_start', 'period_end']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_records');
        Schema::dropIfExists('attendance_records');
        Schema::dropIfExists('departments');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['job_title', 'employment_status', 'hire_date']);
        });
    }
};
