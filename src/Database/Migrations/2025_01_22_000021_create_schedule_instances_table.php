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
        Schema::create('schedule_instances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('template_id')->nullable()->constrained('schedule_templates')->onDelete('set null');
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');

            // Polymorphic relation
            $table->string('schedulable_type');
            $table->unsignedBigInteger('schedulable_id');

            // Instance details
            $table->dateTime('scheduled_at');
            $table->integer('duration_minutes')->default(60);
            $table->string('location')->nullable();
            $table->foreignId('instructor_id')->nullable()->constrained('users')->onDelete('set null');

            // Capacity tracking
            $table->integer('max_participants')->nullable();
            $table->integer('current_participants')->default(0);

            // Status management
            $table->string('status')->default('scheduled'); // scheduled, cancelled, completed, in_progress
            $table->boolean('is_exception')->default(false); // Modified from template
            $table->text('cancellation_reason')->nullable();

            $table->json('metadata')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'scheduled_at'], 'schedule_instances_tenant_date_idx');
            $table->index(['tenant_id', 'schedulable_type', 'schedulable_id'], 'schedule_instances_schedulable_idx');
            $table->index(['tenant_id', 'status'], 'schedule_instances_tenant_status_idx');
            $table->index(['template_id'], 'schedule_instances_template_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('schedule_instances');
    }
};
