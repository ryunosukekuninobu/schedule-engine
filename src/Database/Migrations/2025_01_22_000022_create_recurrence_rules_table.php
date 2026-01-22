<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('recurrence_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('template_id')->constrained('schedule_templates')->onDelete('cascade');

            // Recurrence frequency
            $table->string('frequency'); // daily, weekly, monthly
            $table->integer('interval')->default(1); // 1=every week, 2=biweekly

            // By rules
            $table->json('by_day')->nullable(); // [1,4] = Monday & Thursday
            $table->json('by_month_day')->nullable(); // [1,15] = 1st & 15th
            $table->json('by_month')->nullable(); // [1,6] = January & June

            // Exceptions
            $table->json('exceptions')->nullable(); // ['2025-12-25', '2025-01-01']

            $table->timestamps();

            $table->index(['template_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('recurrence_rules');
    }
};
