<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('story_chats', function (Blueprint $table) {
            $table->string('id', 64)->primary();
            $table->string('title');
            $table->string('story_chat_id', 64);
            $table->timestamps();
        });

        Schema::create('story_messages', function (Blueprint $table) {
            $table->string('id', 64)->primary();
            $table->string('chat_id', 64);
            $table->string('role', 32);
            $table->text('text');
            $table->string('job_id', 64)->nullable();
            $table->string('status', 32)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->foreign('chat_id')->references('id')->on('story_chats')->cascadeOnDelete();
            $table->index(['chat_id', 'created_at']);
            $table->index('job_id');
        });

        Schema::create('story_jobs', function (Blueprint $table) {
            $table->string('id', 64)->primary();
            $table->string('chat_id', 64);
            $table->string('story_chat_id', 64);
            $table->string('user_message_id', 64);
            $table->text('user_text');
            $table->string('status', 32)->default('pending');
            $table->longText('assistant_text')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('claimed_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->foreign('chat_id')->references('id')->on('story_chats')->cascadeOnDelete();
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('story_jobs');
        Schema::dropIfExists('story_messages');
        Schema::dropIfExists('story_chats');
    }
};
