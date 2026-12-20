<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('time_blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 160);
            $table->text('notes')->nullable();

            // Wall clock as the user wrote it, plus the zone it was written in.
            $table->date('date');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('timezone', 64)->default('Africa/Cairo');

            // Derived UTC instants, kept in sync by the model. Every query uses these.
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');

            $table->unsignedSmallInteger('reminder_lead_minutes')->default(10);
            $table->string('recurrence', 16)->default('none');
            $table->json('recurrence_days')->nullable();
            $table->uuid('series_id')->nullable();

            $table->timestamps();

            $table->index(['user_id', 'starts_at']);
            $table->index('series_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('time_blocks');
    }
};
