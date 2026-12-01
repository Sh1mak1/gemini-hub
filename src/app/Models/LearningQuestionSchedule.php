<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LearningQuestionSchedule extends Model
{
    protected $fillable = [
        'user_id',
        'question_id',
        'domain',
        'easiness',
        'interval_days',
        'repetitions',
        'due_at',
        'last_was_correct',
        'lapses',
        'last_answered_at',
    ];

    protected function casts(): array
    {
        return [
            'easiness' => 'float',
            'due_at' => 'datetime',
            'last_was_correct' => 'boolean',
            'last_answered_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
