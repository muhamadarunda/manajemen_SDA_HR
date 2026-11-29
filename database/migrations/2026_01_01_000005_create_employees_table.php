<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('employee_code', 30)->unique();
            $table->string('full_name', 150);
            $table->string('gender', 20)->default('male');
            $table->date('date_of_birth')->nullable();
            $table->string('email', 150)->unique();
            $table->string('phone', 40)->nullable();
            $table->text('address')->nullable();
            $table->string('profile_photo_path', 255)->nullable();

            $table->date('join_date');
            $table->string('employment_type', 30)->default('shift');
            $table->string('employment_status', 30)->default('permanent')->index();
            $table->foreignId('department_id')->constrained('departments')->restrictOnDelete();
            $table->foreignId('position_id')->constrained('positions')->restrictOnDelete();
            $table->foreignId('supervisor_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->foreignId('work_location_id')->nullable()->constrained('work_locations')->nullOnDelete();
            $table->date('contract_start')->nullable();
            $table->date('contract_end')->nullable();

            $table->string('emergency_contact_name', 120)->nullable();
            $table->string('emergency_contact_relation', 60)->nullable();
            $table->string('emergency_contact_phone', 40)->nullable();
            $table->string('education_level', 60)->nullable();
            $table->string('education_institution', 150)->nullable();
            $table->string('bank_name', 80)->nullable();
            $table->string('bank_account_number', 60)->nullable();
            $table->string('bank_account_holder', 120)->nullable();

            $table->boolean('is_active')->default(true)->index();
            $table->timestamp('deactivated_at')->nullable();
            $table->text('deactivation_reason')->nullable();
            $table->timestamps();

            $table->index(['department_id', 'employment_status']);
            $table->index('supervisor_id');
            $table->index('work_location_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
