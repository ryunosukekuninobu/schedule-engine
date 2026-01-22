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
        Schema::table('schedule_instances', function (Blueprint $table) {
            $table->string('schedulable_type')->nullable()->change();
            $table->unsignedBigInteger('schedulable_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('schedule_instances', function (Blueprint $table) {
            $table->string('schedulable_type')->nullable(false)->change();
            $table->unsignedBigInteger('schedulable_id')->nullable(false)->change();
        });
    }
};
