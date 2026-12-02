<?php

namespace App\Http\Controllers;

use App\Models\LearningAiQuestion;
use App\Models\LearningAttempt;
use App\Models\LearningAttemptAnswer;
use App\Models\LearningQuestionSchedule;
use App\Services\Learning\LearningAiTutorService;
use App\Services\Learning\LearningQuestionBank;
use App\Services\Learning\LearningScheduler;
use App\Services\Learning\LearningSetBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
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
            'aiUnreadCount' => LearningAiQuestion::query()
                ->where('user_id', $userId)
                ->whereNull('read_at')
                ->where('status', LearningAiQuestion::STATUS_DONE)
                ->count(),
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
            'answers.*.choice_id' => ['required', 'string', 'max:16'],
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

    public function resetProgress(Request $request): JsonResponse
    {
        $userId = (int) $request->user()->id;

        DB::transaction(function () use ($userId) {
            LearningAttempt::query()->where('user_id', $userId)->delete();
            LearningQuestionSchedule::query()->where('user_id', $userId)->delete();
            LearningAiQuestion::query()->where('user_id', $userId)->delete();
        });

        return response()->json(['ok' => true]);
    }

    public function aiIndex(Request $request): Response
    {
        $items = LearningAiQuestion::query()
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get()
            ->map(fn (LearningAiQuestion $item) => $this->aiSummary($item));

        return Inertia::render('Learning/AiIndex', [
            'items' => $items,
        ]);
    }

    public function aiShow(Request $request, LearningAiQuestion $learningAiQuestion): Response
    {
        abort_unless($learningAiQuestion->user_id === $request->user()->id, 404);

        if ($learningAiQuestion->status === LearningAiQuestion::STATUS_DONE && $learningAiQuestion->read_at === null) {
            $learningAiQuestion->forceFill(['read_at' => now()])->save();
        }

        return Inertia::render('Learning/AiShow', [
            'item' => $this->aiDetail($learningAiQuestion->fresh()),
        ]);
    }

    public function askAi(
        Request $request,
        LearningAiTutorService $tutor,
    ): JsonResponse {
        $data = $request->validate([
            'question_id' => ['nullable', 'string', 'max:120'],
            'domain' => ['nullable', 'string', 'max:32'],
            'question_text' => ['required', 'string', 'max:5000'],
            'code' => ['nullable', 'string', 'max:8000'],
            'explanation' => ['nullable', 'string', 'max:8000'],
            'user_prompt' => ['required', 'string', 'max:4000'],
        ]);

        $record = $tutor->ask((int) $request->user()->id, $data);

        return response()->json([
            'ok' => $record->status === LearningAiQuestion::STATUS_DONE,
            'item' => $this->aiDetail($record),
        ], $record->status === LearningAiQuestion::STATUS_DONE ? 201 : 422);
    }

    public function destroyAi(
        Request $request,
        LearningAiQuestion $learningAiQuestion,
    ): RedirectResponse {
        abort_unless($learningAiQuestion->user_id === $request->user()->id, 404);
        $learningAiQuestion->delete();

        return redirect()
            ->route('learning.ai.index')
            ->with('success', 'AI回答を削除しました。');
    }

    /**
     * @return array<string, mixed>
     */
    private function aiSummary(LearningAiQuestion $item): array
    {
        return [
            'id' => $item->id,
            'question_id' => $item->question_id,
            'domain' => $item->domain,
            'question_text' => $item->question_text,
            'user_prompt' => $item->user_prompt,
            'status' => $item->status,
            'read_at' => $item->read_at?->toIso8601String(),
            'created_at' => $item->created_at?->toIso8601String(),
            'preview' => mb_substr((string) ($item->ai_answer ?? $item->error_message ?? ''), 0, 120),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function aiDetail(LearningAiQuestion $item): array
    {
        return [
            ...$this->aiSummary($item),
            'code' => $item->code,
            'explanation' => $item->explanation,
            'ai_answer' => $item->ai_answer,
            'error_message' => $item->error_message,
        ];
    }
}
