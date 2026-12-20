<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 160);
            $table->text('notes')->nullable();

            $table->date('due_date');
            $table->time('due_time');
            $table->string('due_timezone', 64)->default('Africa/Cairo');
            $table->dateTime('due_at');

            $table->string('priority', 16)->default('normal');
            $table->boolean('done')->default(false);
            $table->timestamp('completed_at')->nullable();
            $table->text('completion_note')->nullable();

            $table->unsignedSmallInteger('reminder_lead_minutes')->default(30);
            $table->string('recurrence', 16)->default('none');
            $table->json('recurrence_days')->nullable();
            $table->uuid('series_id')->nullable();

            $table->timestamps();

            $table->index(['user_id', 'due_at']);
            $table->index(['user_id', 'done']);
            $table->index('series_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
