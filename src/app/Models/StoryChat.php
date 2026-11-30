<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StoryChat extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $table = 'story_chats';

    protected $fillable = [
        'id',
        'title',
        'story_chat_id',
        'first_user_text',
    ];

    /**
     * @return HasMany<StoryMessage, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(StoryMessage::class, 'chat_id')
            ->orderBy('created_at')
            ->orderByRaw("case when role = 'user' then 0 else 1 end")
            ->orderBy('id');
    }

    /**
     * @return HasMany<StoryJob, $this>
     */
    public function jobs(): HasMany
    {
        return $this->hasMany(StoryJob::class, 'chat_id');
    }

    /**
     * Shape matching the local PHP queue JSON chat object.
     *
     * @return array{id: string, title: string, story_chat_id: string, messages: list<array<string, mixed>>, updated_at: string|null}
     */
    public function toApiArray(): array
    {
        $this->loadMissing('messages');

        return [
            'id' => $this->id,
            'title' => $this->title,
            'story_chat_id' => $this->story_chat_id,
            'messages' => $this->messages->map(fn (StoryMessage $message) => $message->toApiArray())->values()->all(),
            'updated_at' => $this->updated_at?->utc()->format('Y-m-d\TH:i:s\Z'),
        ];
    }
}
