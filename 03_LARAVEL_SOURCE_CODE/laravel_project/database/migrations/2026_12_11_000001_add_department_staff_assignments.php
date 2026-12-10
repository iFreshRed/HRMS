<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('departments', 'staff_user_id')) {
            Schema::table('departments', function (Blueprint $table) {
                $table->foreignId('staff_user_id')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
            });
        }

        DB::table('departments')->insertOrIgnore([
            'name' => 'ACCOUNTING',
            'code' => 'ACC',
            'description' => 'Accounting financials and transactions.',
            'status' => 'Active',
            'color' => 'mint',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        if (Schema::hasColumn('departments', 'staff_user_id')) {
            Schema::table('departments', function (Blueprint $table) {
                $table->dropForeign(['staff_user_id']);
                $table->dropColumn('staff_user_id');
            });
        }
    }
};
