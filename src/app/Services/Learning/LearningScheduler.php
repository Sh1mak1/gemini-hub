<?php

namespace App\Services\Learning;

use App\Models\LearningQuestionSchedule;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class LearningScheduler
{
    public const DEFAULT_EASINESS = 2.5;

    public const MIN_EASINESS = 1.3;

    /**
     * Apply a review result using a simplified SM-2 / Ebbinghaus interval update.
     */
    public function applyResult(
        LearningQuestionSchedule $schedule,
        bool $isCorrect,
        CarbonInterface|string|null $answeredAt = null,
    ): LearningQuestionSchedule {
        $answeredAt = Carbon::parse($answeredAt ?? now());

        if (! $isCorrect) {
            $schedule->repetitions = 0;
            $schedule->interval_days = 0;
            $schedule->lapses = (int) $schedule->lapses + 1;
            $schedule->easiness = max(
                self::MIN_EASINESS,
                (float) $schedule->easiness - 0.2,
            );
            $schedule->due_at = $answeredAt->copy()->addHours(4);
            $schedule->last_was_correct = false;
            $schedule->last_answered_at = $answeredAt;
            $schedule->save();

            return $schedule;
        }

        $easiness = (float) $schedule->easiness + 0.1;
        $schedule->easiness = min(3.0, max(self::MIN_EASINESS, $easiness));
        $schedule->repetitions = (int) $schedule->repetitions + 1;

        $interval = match (true) {
            $schedule->repetitions === 1 => 1,
            $schedule->repetitions === 2 => 3,
            default => max(1, (int) round(((int) $schedule->interval_days ?: 3) * (float) $schedule->easiness)),
        };

        $schedule->interval_days = $interval;
        $schedule->due_at = $answeredAt->copy()->addDays($interval)->startOfDay();
        $schedule->last_was_correct = true;
        $schedule->last_answered_at = $answeredAt;
        $schedule->save();

        return $schedule;
    }

    public function firstSeen(
        int $userId,
        string $questionId,
        ?string $domain = null,
    ): LearningQuestionSchedule {
        return LearningQuestionSchedule::query()->firstOrCreate(
            [
                'user_id' => $userId,
                'question_id' => $questionId,
            ],
            [
                'domain' => $domain,
                'easiness' => self::DEFAULT_EASINESS,
                'interval_days' => 0,
                'repetitions' => 0,
                'due_at' => now(),
                'lapses' => 0,
            ],
        );
    }
}
