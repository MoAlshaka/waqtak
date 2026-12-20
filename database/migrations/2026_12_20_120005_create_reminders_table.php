<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // block | task | bill  -- bill is reserved for the money module (v2).
            $table->string('type', 16)->default('block');
            $table->string('subject_type', 64)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();

            $table->dateTime('fire_at');
            $table->string('status', 16)->default('pending');
            $table->string('channel', 16)->default('push');
            $table->string('title', 160);
            $table->text('body')->nullable();
            $table->json('payload')->nullable();

            $table->timestamp('sent_at')->nullable();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->text('error')->nullable();

            $table->timestamps();

            $table->index(['status', 'fire_at']);
            $table->index(['subject_type', 'subject_id']);
            $table->index(['user_id', 'fire_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reminders');
    }
};
