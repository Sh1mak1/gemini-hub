<?php

namespace App\Http\Controllers;

use App\Models\LearningAttempt;
use App\Models\LearningAttemptAnswer;
use App\Services\Learning\LearningQuestionBank;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class LearningController extends Controller
{
    public function index(LearningQuestionBank $bank): Response
    {
        return Inertia::render('Learning/Index', [
            'genres' => $bank->genres(),
            'questionsByGenre' => $bank->questionsByGenre(),
            'packVersion' => $bank->version(),
        ]);
    }

    public function storeAttempt(Request $request): JsonResponse
    {
        $data = $request->validate([
            'client_uuid' => ['required', 'uuid'],
            'genre' => ['required', 'string', Rule::in(['laravel', 'react', 'aws', 'all'])],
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

        $userId = $request->user()->id;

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

        $correctCount = collect($data['answers'])->where('is_correct', true)->count();

        $attempt = DB::transaction(function () use ($data, $userId, $correctCount) {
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
