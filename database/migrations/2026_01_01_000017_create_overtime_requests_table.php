<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('overtime_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->date('overtime_date');
            $table->string('planned_start', 5);
            $table->string('planned_end', 5);
            $table->unsignedInteger('planned_minutes');
            $table->string('actual_start', 5)->nullable();
            $table->string('actual_end', 5)->nullable();
            $table->unsignedInteger('actual_minutes')->nullable();
            $table->text('reason');
            $table->string('status', 30)->default('pending')->index();

            $table->foreignId('supervisor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('supervisor_action_at')->nullable();
            $table->text('supervisor_comment')->nullable();

            $table->foreignId('hr_validator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('hr_validated_at')->nullable();
            $table->text('hr_comment')->nullable();

            $table->unsignedBigInteger('payroll_period_id')->nullable()->index();
            $table->timestamps();

            $table->index(['employee_id', 'overtime_date']);
            $table->index(['status', 'overtime_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('overtime_requests');
    }
};
