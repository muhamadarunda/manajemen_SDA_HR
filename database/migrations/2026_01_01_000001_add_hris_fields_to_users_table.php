<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 30)->default('employee')->after('password')->index();
            $table->boolean('is_active')->default(true)->after('role')->index();
            $table->boolean('can_access_payroll')->default(false)->after('is_active');
            $table->boolean('can_access_biometrics')->default(false)->after('can_access_payroll');
            $table->timestamp('last_login_at')->nullable()->after('can_access_biometrics');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'role',
                'is_active',
                'can_access_payroll',
                'can_access_biometrics',
                'last_login_at',
            ]);
        });
    }
};
