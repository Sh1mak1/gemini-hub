<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('learning_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('client_uuid')->unique();
            $table->string('genre', 32);
            $table->unsignedInteger('correct_count');
            $table->unsignedInteger('total_count');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'finished_at']);
            $table->index(['user_id', 'genre']);
        });

        Schema::create('learning_attempt_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_attempt_id')->constrained('learning_attempts')->cascadeOnDelete();
            $table->string('question_id');
            $table->string('choice_id', 8);
            $table->boolean('is_correct');
            $table->json('tags')->nullable();
            $table->unsignedInteger('position');
            $table->timestamp('answered_at')->nullable();
            $table->timestamps();

            $table->index(['learning_attempt_id', 'position']);
            $table->index('question_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_attempt_answers');
        Schema::dropIfExists('learning_attempts');
    }
};
