<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('positions', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('payroll_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->timestamps();
        });

        Schema::create('company_holidays', function (Blueprint $table) {
            $table->id();
            $table->string('name', 160);
            $table->date('holiday_date');
            $table->string('type', 20);
            $table->timestamps();
            $table->unique(['name', 'holiday_date']);
            $table->index('holiday_date');
        });

        DB::table('payroll_groups')->insert([
            ['name' => 'Probationary', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Regular', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Part-time', 'created_at' => now(), 'updated_at' => now()],
        ]);

        Schema::table('users', function (Blueprint $table) {
            $table->string('first_name', 120)->nullable();
            $table->string('middle_name', 120)->nullable();
            $table->string('last_name', 120)->nullable();
            $table->string('contact_number', 40)->nullable();
            $table->text('address')->nullable();
            $table->string('gender', 40)->nullable();
            $table->foreignId('position_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('salary_rate', 12, 2)->nullable();
            $table->string('salary_rate_basis', 16)->default('monthly');
            $table->foreignId('payroll_group_id')->nullable()->constrained()->nullOnDelete();
        });

        $jobTitles = DB::table('users')
            ->whereNotNull('job_title')
            ->where('job_title', '!=', '')
            ->distinct()
            ->pluck('job_title');

        foreach ($jobTitles as $jobTitle) {
            $positionId = DB::table('positions')->where('name', $jobTitle)->value('id');

            if ($positionId === null) {
                $positionId = DB::table('positions')->insertGetId([
                    'name' => $jobTitle,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('users')
                ->where('job_title', $jobTitle)
                ->update(['position_id' => $positionId]);
        }

        Schema::table('payroll_records', function (Blueprint $table) {
            $table->decimal('phic', 12, 2)->default(0)->after('deductions');
            $table->decimal('hdmf', 12, 2)->default(0)->after('phic');
        });
    }

    public function down(): void
    {
        Schema::table('payroll_records', function (Blueprint $table) {
            $table->dropColumn(['phic', 'hdmf']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('position_id');
            $table->dropConstrainedForeignId('payroll_group_id');
            $table->dropColumn([
                'first_name',
                'middle_name',
                'last_name',
                'contact_number',
                'address',
                'gender',
                'salary_rate',
                'salary_rate_basis',
            ]);
        });

        Schema::dropIfExists('company_holidays');
        Schema::dropIfExists('payroll_groups');
        Schema::dropIfExists('positions');
    }
};
