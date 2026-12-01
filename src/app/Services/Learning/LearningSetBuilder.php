<?php

namespace App\Services\Learning;

use App\Models\LearningQuestionSchedule;
use Illuminate\Support\Collection;

class LearningSetBuilder
{
    public const DEFAULT_SIZE = 10;

    public const NEW_RATIO = 0.3;

    public function __construct(
        private LearningQuestionBank $bank,
        private LearningWeaknessAnalyzer $weaknessAnalyzer,
    ) {}

    /**
     * Build today's set: due reviews (esp. weak tags) + new + fillers.
     *
     * @return array{
     *   mode: string,
     *   genre: string,
     *   size: int,
     *   question_ids: list<string>,
     *   questions: list<array<string, mixed>>,
     *   breakdown: array{due: int, weak: int, new: int, filler: int},
     *   weak_tags: list<array{tag: string, attempts: int, correct: int, accuracy: float, score: float}>,
     *   due_count: int
     * }
     */
    public function build(int $userId, string $genre, string $mode = 'balanced', ?int $size = null): array
    {
        $size = max(1, $size ?? self::DEFAULT_SIZE);
        /** @var Collection<int, array<string, mixed>> $pool */
        $pool = collect($this->bank->questionsByGenre()[$genre] ?? [])->values();
        $questionIds = $pool->pluck('id')->filter()->values()->all();
        $byId = $pool->keyBy('id');

        $weakTags = $this->weaknessAnalyzer->topWeakTags($userId, $questionIds, 5);
        $weakTagNames = array_map(fn (array $row) => $row['tag'], $weakTags);

        $schedules = LearningQuestionSchedule::query()
            ->where('user_id', $userId)
            ->whereIn('question_id', $questionIds)
            ->get()
            ->keyBy('question_id');

        $now = now();
        $seenIds = $schedules->keys()->all();

        /** @var Collection<int, array<string, mixed>> $newPool */
        $newPool = $pool
            ->reject(fn (array $question) => in_array($question['id'], $seenIds, true))
            ->values();

        $dueSchedules = $schedules
            ->filter(fn (LearningQuestionSchedule $schedule) => $schedule->due_at === null || $schedule->due_at->lte($now))
            ->sortByDesc(function (LearningQuestionSchedule $schedule) use ($byId, $weakTagNames) {
                $question = $byId->get($schedule->question_id);
                $tags = is_array($question['tags'] ?? null) ? $question['tags'] : [];
                $weakHits = count(array_intersect($tags, $weakTagNames));
                $wrongBoost = $schedule->last_was_correct === false ? 2 : 0;

                return ($weakHits * 10) + $wrongBoost;
            })
            ->values();

        $selected = collect();
        $breakdown = ['due' => 0, 'weak' => 0, 'new' => 0, 'filler' => 0];

        $targetNew = $mode === 'weakness'
            ? max(1, (int) floor($size * 0.2))
            : (int) round($size * self::NEW_RATIO);
        $targetReview = max(0, $size - $targetNew);

        foreach ($dueSchedules as $schedule) {
            if ($selected->count() >= $targetReview) {
                break;
            }
            if ($selected->contains($schedule->question_id)) {
                continue;
            }

            $question = $byId->get($schedule->question_id);
            $tags = is_array($question['tags'] ?? null) ? $question['tags'] : [];
            $isWeak = count(array_intersect($tags, $weakTagNames)) > 0;

            $selected->push($schedule->question_id);
            $breakdown['due']++;
            if ($isWeak) {
                $breakdown['weak']++;
            }
        }

        if ($mode === 'weakness') {
            $weakCandidates = $pool
                ->filter(function (array $question) use ($weakTagNames, $selected) {
                    if ($selected->contains($question['id'])) {
                        return false;
                    }
                    $tags = is_array($question['tags'] ?? null) ? $question['tags'] : [];

                    return count(array_intersect($tags, $weakTagNames)) > 0;
                })
                ->pluck('id');

            foreach ($weakCandidates as $questionId) {
                if ($selected->count() >= $size) {
                    break;
                }
                $selected->push($questionId);
                $breakdown['weak']++;
            }
        }

        foreach ($newPool as $question) {
            if ($selected->count() >= $size) {
                break;
            }
            if ($breakdown['new'] >= $targetNew) {
                break;
            }
            if ($selected->contains($question['id'])) {
                continue;
            }

            $selected->push($question['id']);
            $breakdown['new']++;
        }

        if ($selected->count() < $size) {
            $upcoming = $schedules
                ->reject(fn (LearningQuestionSchedule $schedule) => $selected->contains($schedule->question_id))
                ->sortBy(fn (LearningQuestionSchedule $schedule) => $schedule->due_at?->timestamp ?? PHP_INT_MAX)
                ->values();

            foreach ($upcoming as $schedule) {
                if ($selected->count() >= $size) {
                    break;
                }
                $selected->push($schedule->question_id);
                $breakdown['filler']++;
            }
        }

        if ($selected->count() < $size) {
            foreach ($pool as $question) {
                if ($selected->count() >= $size) {
                    break;
                }
                if ($selected->contains($question['id'])) {
                    continue;
                }
                $selected->push($question['id']);
                $breakdown['filler']++;
            }
        }

        $questions = $selected
            ->map(fn (string $id) => $byId->get($id))
            ->filter()
            ->values()
            ->all();

        return [
            'mode' => $mode,
            'genre' => $genre,
            'size' => count($questions),
            'question_ids' => array_values(array_map(fn (array $question) => $question['id'], $questions)),
            'questions' => $questions,
            'breakdown' => $breakdown,
            'weak_tags' => $weakTags,
            'due_count' => $dueSchedules->count(),
        ];
    }

    /**
     * @return array{due_count: int, weak_tags: list<array{tag: string, attempts: int, correct: int, accuracy: float, score: float}>}
     */
    public function summary(int $userId, string $genre): array
    {
        $pool = collect($this->bank->questionsByGenre()[$genre] ?? []);
        $questionIds = $pool->pluck('id')->filter()->values()->all();

        $dueCount = LearningQuestionSchedule::query()
            ->where('user_id', $userId)
            ->whereIn('question_id', $questionIds)
            ->where(function ($query) {
                $query->whereNull('due_at')->orWhere('due_at', '<=', now());
            })
            ->count();

        return [
            'due_count' => $dueCount,
            'weak_tags' => $this->weaknessAnalyzer->topWeakTags($userId, $questionIds, 5),
        ];
    }
}
