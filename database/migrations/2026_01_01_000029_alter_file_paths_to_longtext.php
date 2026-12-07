<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->longText('profile_photo_path')->nullable()->change();
        });

        Schema::table('leave_requests', function (Blueprint $table) {
            $table->longText('document_path')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->string('profile_photo_path', 255)->nullable()->change();
        });

        Schema::table('leave_requests', function (Blueprint $table) {
            $table->string('document_path', 255)->nullable()->change();
        });
    }
};
