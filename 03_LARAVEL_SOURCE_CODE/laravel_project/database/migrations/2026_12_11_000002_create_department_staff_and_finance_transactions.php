<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('finance_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained()->cascadeOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('transaction_date');
            $table->string('type', 16);
            $table->string('category', 120);
            $table->string('payee', 255);
            $table->decimal('amount', 12, 2);
            $table->string('reference', 120)->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 16)->default('Recorded');
            $table->timestamps();
            $table->index(['department_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('finance_transactions');

    }
};
