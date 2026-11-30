<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('story_chats', function (Blueprint $table) {
            $table->text('first_user_text')->nullable();
        });

        // Backfill from earliest job per chat (best-effort for existing rows).
        $chatIds = DB::table('story_chats')->pluck('id');
        foreach ($chatIds as $chatId) {
            $first = DB::table('story_jobs')
                ->where('chat_id', $chatId)
                ->orderBy('created_at')
                ->orderBy('id')
                ->value('user_text');

            if (is_string($first) && $first !== '') {
                DB::table('story_chats')->where('id', $chatId)->update([
                    'first_user_text' => $first,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('story_chats', function (Blueprint $table) {
            $table->dropColumn('first_user_text');
        });
    }
};
