<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('timezone', 64)->default('Africa/Cairo')->after('email');
            $table->string('locale', 5)->default('ar')->after('timezone');
            $table->string('role', 16)->default('user')->after('locale');
            $table->string('status', 16)->default('active')->after('role');
            $table->string('plan', 16)->default('free')->after('status');
            $table->timestamp('plan_expires_at')->nullable()->after('plan');
            $table->timestamp('last_active_at')->nullable()->after('plan_expires_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'timezone', 'locale', 'role', 'status',
                'plan', 'plan_expires_at', 'last_active_at',
            ]);
        });
    }
};
