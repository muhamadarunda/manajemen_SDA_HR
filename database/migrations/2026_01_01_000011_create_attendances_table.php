<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('schedule_id')->unique()->constrained('employee_shift_schedules')->restrictOnDelete();
            $table->foreignId('work_location_id')->nullable()->constrained('work_locations')->nullOnDelete();
            $table->date('work_date');
            $table->string('status', 30)->default('present')->index();

            $table->dateTime('check_in_at')->nullable();
            $table->dateTime('check_out_at')->nullable();
            $table->unsignedInteger('late_minutes')->default(0);
            $table->unsignedInteger('work_duration_minutes')->default(0);

            $table->decimal('check_in_face_distance', 8, 6)->nullable();
            $table->boolean('check_in_face_verified')->default(false);
            $table->decimal('check_out_face_distance', 8, 6)->nullable();
            $table->boolean('check_out_face_verified')->default(false);
            $table->string('face_model_version', 50)->nullable();

            $table->decimal('check_in_latitude', 10, 7)->nullable();
            $table->decimal('check_in_longitude', 10, 7)->nullable();
            $table->decimal('check_in_gps_accuracy', 8, 2)->nullable();
            $table->decimal('check_in_distance_meters', 10, 2)->nullable();
            $table->boolean('check_in_gps_verified')->default(false);

            $table->decimal('check_out_latitude', 10, 7)->nullable();
            $table->decimal('check_out_longitude', 10, 7)->nullable();
            $table->decimal('check_out_gps_accuracy', 8, 2)->nullable();
            $table->decimal('check_out_distance_meters', 10, 2)->nullable();
            $table->boolean('check_out_gps_verified')->default(false);

            $table->boolean('is_manually_adjusted')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['work_date', 'status']);
            $table->index(['employee_id', 'work_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
