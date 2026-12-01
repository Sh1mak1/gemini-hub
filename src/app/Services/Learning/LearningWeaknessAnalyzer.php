<?php

namespace App\Services\Learning;

use App\Models\LearningAttemptAnswer;
use Illuminate\Support\Collection;

class LearningWeaknessAnalyzer
{
    public function __construct(
        private LearningQuestionBank $bank,
    ) {}

    /**
     * @param  list<string>|null  $questionIds  Limit to questions in a genre pool.
     * @return list<array{tag: string, attempts: int, correct: int, accuracy: float, score: float}>
     */
    public function topWeakTags(int $userId, ?array $questionIds = null, int $limit = 5): array
    {
        return $this->tagStats($userId, $questionIds)
            ->sortByDesc('score')
            ->take($limit)
            ->values()
            ->all();
    }

    /**
     * @param  list<string>|null  $questionIds
     * @return Collection<int, array{tag: string, attempts: int, correct: int, accuracy: float, score: float}>
     */
    public function tagStats(int $userId, ?array $questionIds = null): Collection
    {
        $query = LearningAttemptAnswer::query()
            ->select([
                'learning_attempt_answers.question_id',
                'learning_attempt_answers.is_correct',
                'learning_attempt_answers.tags',
                'learning_attempt_answers.answered_at',
                'learning_attempt_answers.created_at',
            ])
            ->join('learning_attempts', 'learning_attempts.id', '=', 'learning_attempt_answers.learning_attempt_id')
            ->where('learning_attempts.user_id', $userId)
            ->orderByDesc('learning_attempt_answers.id')
            ->limit(500);

        if ($questionIds !== null) {
            $query->whereIn('learning_attempt_answers.question_id', $questionIds);
        }

        /** @var array<string, array{attempts: int, correct: int, weighted_attempts: float, weighted_correct: float}> $buckets */
        $buckets = [];
        $now = now();

        foreach ($query->get() as $answer) {
            $tags = is_array($answer->tags) ? $answer->tags : [];
            if ($tags === []) {
                continue;
            }

            $answeredAt = $answer->answered_at ?? $answer->created_at ?? $now;
            $ageDays = max(0, $answeredAt->diffInDays($now));
            $weight = 1 / (1 + ($ageDays / 14));

            foreach ($tags as $tag) {
                $tag = (string) $tag;
                if ($tag === '') {
                    continue;
                }

                if (! isset($buckets[$tag])) {
                    $buckets[$tag] = [
                        'attempts' => 0,
                        'correct' => 0,
                        'weighted_attempts' => 0.0,
                        'weighted_correct' => 0.0,
                    ];
                }

                $buckets[$tag]['attempts']++;
                $buckets[$tag]['weighted_attempts'] += $weight;
                if ($answer->is_correct) {
                    $buckets[$tag]['correct']++;
                    $buckets[$tag]['weighted_correct'] += $weight;
                }
            }
        }

        return collect($buckets)
            ->map(function (array $stats, string $tag) {
                $accuracy = $stats['attempts'] > 0
                    ? $stats['correct'] / $stats['attempts']
                    : 1.0;
                $weightedAccuracy = $stats['weighted_attempts'] > 0
                    ? $stats['weighted_correct'] / $stats['weighted_attempts']
                    : 1.0;

                // Higher score = weaker. Favor low accuracy and enough samples.
                $score = (1 - $weightedAccuracy) * log(1 + $stats['attempts'], 2);

                return [
                    'tag' => $tag,
                    'attempts' => $stats['attempts'],
                    'correct' => $stats['correct'],
                    'accuracy' => round($accuracy, 3),
                    'score' => round($score, 3),
                ];
            })
            ->values();
    }

    /**
     * @return list<string>
     */
    public function weakTagNames(int $userId, ?array $questionIds = null, int $limit = 5): array
    {
        return array_map(
            fn (array $row) => $row['tag'],
            $this->topWeakTags($userId, $questionIds, $limit),
        );
    }
}
