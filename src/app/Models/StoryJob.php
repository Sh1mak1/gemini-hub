<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StoryJob extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $table = 'story_jobs';

    protected $fillable = [
        'id',
        'chat_id',
        'story_chat_id',
        'user_message_id',
        'user_text',
        'status',
        'assistant_text',
        'error',
        'claimed_at',
        'completed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'claimed_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<StoryChat, $this>
     */
    public function chat(): BelongsTo
    {
        return $this->belongsTo(StoryChat::class, 'chat_id');
    }

    /**
     * Shape matching the local PHP queue JSON job object.
     *
     * @return array<string, mixed>
     */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'chat_id' => $this->chat_id,
            'story_chat_id' => $this->story_chat_id,
            'user_message_id' => $this->user_message_id,
            'user_text' => $this->user_text,
            'status' => $this->status,
            'assistant_text' => $this->assistant_text,
            'error' => $this->error,
            'created_at' => $this->created_at?->utc()->format('Y-m-d\TH:i:s\Z'),
            'claimed_at' => $this->claimed_at?->utc()->format('Y-m-d\TH:i:s\Z'),
            'completed_at' => $this->completed_at?->utc()->format('Y-m-d\TH:i:s\Z'),
        ];
    }
}
