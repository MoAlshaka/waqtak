<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('time_blocks', function (Blueprint $table) {
            $table->smallInteger('reminder_lead_minutes')->default(10)->change();
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->smallInteger('reminder_lead_minutes')->default(30)->change();
        });
    }

    public function down(): void
    {
        Schema::table('time_blocks', function (Blueprint $table) {
            $table->unsignedSmallInteger('reminder_lead_minutes')->default(10)->change();
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->unsignedSmallInteger('reminder_lead_minutes')->default(30)->change();
        });
    }
};
