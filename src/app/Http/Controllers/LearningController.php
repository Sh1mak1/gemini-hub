<?php

namespace App\Http\Controllers;

use App\Models\LearningAttempt;
use App\Models\LearningAttemptAnswer;
use App\Services\Learning\LearningQuestionBank;
use App\Services\Learning\LearningScheduler;
use App\Services\Learning\LearningSetBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class LearningController extends Controller
{
    public function index(
        Request $request,
        LearningQuestionBank $bank,
        LearningSetBuilder $setBuilder,
    ): Response {
        $userId = (int) $request->user()->id;
        $summaries = [];

        foreach (['laravel', 'react', 'aws', 'all'] as $genre) {
            $summaries[$genre] = $setBuilder->summary($userId, $genre);
        }

        return Inertia::render('Learning/Index', [
            'genres' => $bank->genres(),
            'questionsByGenre' => $bank->questionsByGenre(),
            'packVersion' => $bank->version(),
            'summaries' => $summaries,
            'defaultSetSize' => LearningSetBuilder::DEFAULT_SIZE,
        ]);
    }

    public function buildSet(
        Request $request,
        LearningSetBuilder $setBuilder,
    ): JsonResponse {
        $data = $request->validate([
            'genre' => ['required', 'string', Rule::in(['laravel', 'react', 'aws', 'all'])],
            'mode' => ['required', 'string', Rule::in(['balanced', 'weakness'])],
            'size' => ['nullable', 'integer', 'min:1', 'max:30'],
        ]);

        $set = $setBuilder->build(
            (int) $request->user()->id,
            $data['genre'],
            $data['mode'],
            $data['size'] ?? null,
        );

        return response()->json($set);
    }

    public function storeAttempt(
        Request $request,
        LearningQuestionBank $bank,
        LearningScheduler $scheduler,
    ): JsonResponse {
        $data = $request->validate([
            'client_uuid' => ['required', 'uuid'],
            'genre' => ['required', 'string', Rule::in(['laravel', 'react', 'aws', 'all'])],
            'mode' => ['nullable', 'string', Rule::in(['balanced', 'weakness', 'manual'])],
            'started_at' => ['nullable', 'date'],
            'finished_at' => ['nullable', 'date'],
            'answers' => ['required', 'array', 'min:1'],
            'answers.*.question_id' => ['required', 'string', 'max:120'],
            'answers.*.choice_id' => ['required', 'string', 'max:8'],
            'answers.*.is_correct' => ['required', 'boolean'],
            'answers.*.tags' => ['nullable', 'array'],
            'answers.*.tags.*' => ['string', 'max:64'],
            'answers.*.answered_at' => ['nullable', 'date'],
        ]);

        $userId = (int) $request->user()->id;

        $existing = LearningAttempt::query()
            ->where('client_uuid', $data['client_uuid'])
            ->where('user_id', $userId)
            ->first();

        if ($existing) {
            return response()->json([
                'ok' => true,
                'id' => $existing->id,
                'deduped' => true,
            ]);
        }

        $domainByQuestion = [];
        foreach ($bank->questionsByDomain() as $domain => $questions) {
            foreach ($questions as $question) {
                $domainByQuestion[$question['id']] = $domain;
            }
        }

        $correctCount = collect($data['answers'])->where('is_correct', true)->count();

        $attempt = DB::transaction(function () use ($data, $userId, $correctCount, $scheduler, $domainByQuestion) {
            $attempt = LearningAttempt::query()->create([
                'user_id' => $userId,
                'client_uuid' => $data['client_uuid'],
                'genre' => $data['genre'],
                'correct_count' => $correctCount,
                'total_count' => count($data['answers']),
                'started_at' => $data['started_at'] ?? null,
                'finished_at' => $data['finished_at'] ?? now(),
            ]);

            foreach (array_values($data['answers']) as $index => $answer) {
                LearningAttemptAnswer::query()->create([
                    'learning_attempt_id' => $attempt->id,
                    'question_id' => $answer['question_id'],
                    'choice_id' => $answer['choice_id'],
                    'is_correct' => $answer['is_correct'],
                    'tags' => $answer['tags'] ?? [],
                    'position' => $index + 1,
                    'answered_at' => $answer['answered_at'] ?? null,
                ]);

                $schedule = $scheduler->firstSeen(
                    $userId,
                    $answer['question_id'],
                    $domainByQuestion[$answer['question_id']] ?? null,
                );

                $scheduler->applyResult(
                    $schedule,
                    (bool) $answer['is_correct'],
                    isset($answer['answered_at']) ? $answer['answered_at'] : now(),
                );
            }

            return $attempt;
        });

        return response()->json([
            'ok' => true,
            'id' => $attempt->id,
            'deduped' => false,
        ], 201);
    }
}
