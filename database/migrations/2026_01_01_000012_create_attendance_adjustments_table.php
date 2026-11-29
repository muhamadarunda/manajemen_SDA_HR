<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_id')->constrained('attendances')->cascadeOnDelete();
            $table->foreignId('adjusted_by')->constrained('users')->restrictOnDelete();
            $table->dateTime('original_check_in_at')->nullable();
            $table->dateTime('original_check_out_at')->nullable();
            $table->string('original_status', 30);
            $table->dateTime('new_check_in_at')->nullable();
            $table->dateTime('new_check_out_at')->nullable();
            $table->string('new_status', 30);
            $table->text('reason');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['attendance_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_adjustments');
    }
};
