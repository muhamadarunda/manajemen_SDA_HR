<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shifts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 100);
            $table->string('start_time', 5);
            $table->string('end_time', 5);
            $table->string('break_start', 5)->nullable();
            $table->string('break_end', 5)->nullable();
            $table->unsignedInteger('grace_period_minutes')->default(15);
            $table->unsignedInteger('early_check_in_minutes')->default(60);
            $table->unsignedInteger('work_duration_minutes')->default(480);
            $table->boolean('crosses_midnight')->default(false);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shifts');
    }
};
