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
        Schema::create('schedule_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');

            // Polymorphic relation to schedulable entities (class, event, etc.)
            $table->string('schedulable_type'); // class, event, reservation
            $table->unsignedBigInteger('schedulable_id');

            $table->string('name');
            $table->text('description')->nullable();

            // Recurrence pattern
            $table->string('recurrence_pattern'); // weekly, biweekly, monthly, custom
            $table->json('recurrence_data'); // {day_of_week: 4, time: "16:00", etc}

            // Date range
            $table->date('start_date');
            $table->date('end_date')->nullable();

            // Schedule details
            $table->integer('duration_minutes')->default(60);
            $table->string('location')->nullable();
            $table->foreignId('instructor_id')->nullable()->constrained('users')->onDelete('set null');
            $table->integer('max_participants')->nullable();

            $table->boolean('is_active')->default(true);
            $table->json('metadata')->nullable();

            $table->timestamps();

            $table->index(['tenant_id', 'schedulable_type', 'schedulable_id'], 'schedule_templates_schedulable_idx');
            $table->index(['tenant_id', 'is_active'], 'schedule_templates_tenant_active_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('schedule_templates');
    }
};
