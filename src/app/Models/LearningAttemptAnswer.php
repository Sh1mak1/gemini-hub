<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LearningAttemptAnswer extends Model
{
    protected $fillable = [
        'learning_attempt_id',
        'question_id',
        'choice_id',
        'is_correct',
        'tags',
        'position',
        'answered_at',
    ];

    protected function casts(): array
    {
        return [
            'is_correct' => 'boolean',
            'tags' => 'array',
            'answered_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<LearningAttempt, $this>
     */
    public function attempt(): BelongsTo
    {
        return $this->belongsTo(LearningAttempt::class, 'learning_attempt_id');
    }
}
