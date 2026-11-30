<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StoryMessage extends Model
{
    public $incrementing = false;

    public $timestamps = false;

    protected $keyType = 'string';

    protected $table = 'story_messages';

    protected $fillable = [
        'id',
        'chat_id',
        'role',
        'text',
        'job_id',
        'status',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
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
     * @return array<string, mixed>
     */
    public function toApiArray(): array
    {
        $payload = [
            'id' => $this->id,
            'role' => $this->role,
            'text' => $this->text,
            'created_at' => $this->created_at?->utc()->format('Y-m-d\TH:i:s\Z'),
        ];

        if ($this->job_id !== null) {
            $payload['job_id'] = $this->job_id;
        }

        if ($this->status !== null) {
            $payload['status'] = $this->status;
        }

        return $payload;
    }
}
