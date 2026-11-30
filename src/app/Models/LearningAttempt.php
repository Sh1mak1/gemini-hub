<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LearningAttempt extends Model
{
    protected $fillable = [
        'user_id',
        'client_uuid',
        'genre',
        'correct_count',
        'total_count',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<LearningAttemptAnswer, $this>
     */
    public function answers(): HasMany
    {
        return $this->hasMany(LearningAttemptAnswer::class);
    }
}
