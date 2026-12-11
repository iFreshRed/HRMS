<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('remembered_birthdays', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->date('birthday_date');
            $table->timestamps();
            $table->index(['user_id', 'birthday_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('remembered_birthdays');
    }
};
