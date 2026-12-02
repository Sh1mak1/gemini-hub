<?php

namespace App\Services\Learning;

use App\Models\LearningAiQuestion;
use App\Services\Gemini\GeminiClient;
use Throwable;

class LearningAiTutorService
{
    public function __construct(
        private GeminiClient $gemini,
    ) {}

    /**
     * @param  array{
     *   question_id?: string|null,
     *   domain?: string|null,
     *   question_text: string,
     *   code?: string|null,
     *   explanation?: string|null,
     *   user_prompt: string
     * }  $payload
     */
    public function ask(int $userId, array $payload): LearningAiQuestion
    {
        $record = LearningAiQuestion::query()->create([
            'user_id' => $userId,
            'question_id' => $payload['question_id'] ?? null,
            'domain' => $payload['domain'] ?? null,
            'question_text' => $payload['question_text'],
            'code' => $payload['code'] ?? null,
            'explanation' => $payload['explanation'] ?? null,
            'user_prompt' => $payload['user_prompt'],
            'status' => LearningAiQuestion::STATUS_PENDING,
        ]);

        try {
            $result = $this->gemini->generateStructured(
                model: (string) config('gemini.models.flash'),
                prompt: $this->buildPrompt($payload),
                responseSchema: [
                    'type' => 'object',
                    'properties' => [
                        'answer' => [
                            'type' => 'string',
                            'description' => '日本語での詳細な解説・回答',
                        ],
                    ],
                    'required' => ['answer'],
                ],
            );

            $answer = trim((string) ($result['answer'] ?? ''));
            if ($answer === '') {
                throw new \RuntimeException('Gemini returned an empty answer.');
            }

            $record->fill([
                'ai_answer' => $answer,
                'status' => LearningAiQuestion::STATUS_DONE,
                'error_message' => null,
            ])->save();
        } catch (Throwable $exception) {
            $record->fill([
                'status' => LearningAiQuestion::STATUS_FAILED,
                'error_message' => mb_substr($exception->getMessage(), 0, 500),
            ])->save();
        }

        return $record->fresh();
    }

    /**
     * @param  array{
     *   question_text: string,
     *   code?: string|null,
     *   explanation?: string|null,
     *   user_prompt: string
     * }  $payload
     */
    private function buildPrompt(array $payload): string
    {
        $code = trim((string) ($payload['code'] ?? ''));
        $explanation = trim((string) ($payload['explanation'] ?? ''));

        $sections = [
            'あなたは Laravel / React / AWS を教える実務寄りの講師です。',
            '次の一問一答の問題・既存解説・学習者の疑問を踏まえ、より詳細に日本語で解説してください。',
            '専門用語は必要に応じて簡潔に定義し、誤解しやすい点も補足してください。',
            '回答だけを書き、前置きやメタ説明は不要です。',
            '',
            '【問題】',
            trim($payload['question_text']),
        ];

        if ($code !== '') {
            $sections[] = '';
            $sections[] = '【コード】';
            $sections[] = $code;
        }

        if ($explanation !== '') {
            $sections[] = '';
            $sections[] = '【既存の解説】';
            $sections[] = $explanation;
        }

        $sections[] = '';
        $sections[] = '【学習者の疑問・深掘りしたい点】';
        $sections[] = trim($payload['user_prompt']);

        return implode("\n", $sections);
    }
}
