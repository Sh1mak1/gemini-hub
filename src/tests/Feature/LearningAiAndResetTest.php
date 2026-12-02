<?php

namespace Tests\Feature;

use App\Models\LearningAiQuestion;
use App\Models\LearningAttempt;
use App\Models\LearningQuestionSchedule;
use App\Models\User;
use App\Services\Gemini\GeminiClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class LearningAiAndResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_ask_ai_and_view_then_delete_answer(): void
    {
        $owner = User::factory()->create([
            'role' => User::ROLE_OWNER,
        ]);

        $gemini = Mockery::mock(GeminiClient::class);
        $gemini->shouldReceive('generateStructured')
            ->once()
            ->andReturn(['answer' => 'Eloquent の with() で事前ロードします。']);
        $this->app->instance(GeminiClient::class, $gemini);

        $this->actingAs($owner)
            ->postJson(route('learning.ai.ask'), [
                'question_id' => 'laravel-eloquent-001',
                'domain' => 'laravel',
                'question_text' => 'N+1 問題とは？',
                'code' => 'User::with("posts")->get();',
                'explanation' => 'リレーションをループ内で読むとクエリが増える。',
                'user_prompt' => 'with と load の違いは？',
            ])
            ->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('item.status', LearningAiQuestion::STATUS_DONE);

        $record = LearningAiQuestion::query()->first();
        $this->assertNotNull($record);
        $this->assertSame('Eloquent の with() で事前ロードします。', $record->ai_answer);
        $this->assertNull($record->read_at);

        $this->actingAs($owner)
            ->get(route('learning.ai.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Learning/AiIndex')
                ->has('items', 1)
            );

        $this->actingAs($owner)
            ->get(route('learning.ai.show', $record))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Learning/AiShow')
                ->where('item.id', $record->id)
                ->where('item.ai_answer', 'Eloquent の with() で事前ロードします。')
            );

        $this->assertNotNull($record->fresh()->read_at);

        $this->actingAs($owner)
            ->delete(route('learning.ai.destroy', $record))
            ->assertRedirect(route('learning.ai.index'));

        $this->assertDatabaseCount('learning_ai_questions', 0);
    }

    public function test_ask_ai_records_failure_when_gemini_errors(): void
    {
        $owner = User::factory()->create([
            'role' => User::ROLE_OWNER,
        ]);

        $gemini = Mockery::mock(GeminiClient::class);
        $gemini->shouldReceive('generateStructured')
            ->once()
            ->andThrow(new \RuntimeException('Gemini unavailable'));
        $this->app->instance(GeminiClient::class, $gemini);

        $this->actingAs($owner)
            ->postJson(route('learning.ai.ask'), [
                'question_text' => '問題文',
                'user_prompt' => 'もっと詳しく',
            ])
            ->assertStatus(422)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('item.status', LearningAiQuestion::STATUS_FAILED);

        $this->assertDatabaseHas('learning_ai_questions', [
            'user_id' => $owner->id,
            'status' => LearningAiQuestion::STATUS_FAILED,
        ]);
    }

    public function test_owner_can_reset_learning_progress(): void
    {
        $owner = User::factory()->create([
            'role' => User::ROLE_OWNER,
        ]);

        $attempt = LearningAttempt::query()->create([
            'user_id' => $owner->id,
            'client_uuid' => 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa',
            'genre' => 'laravel',
            'correct_count' => 0,
            'total_count' => 1,
            'finished_at' => now(),
        ]);

        $attempt->answers()->create([
            'question_id' => 'laravel-eloquent-001',
            'choice_id' => 'unknown',
            'is_correct' => false,
            'tags' => ['n+1'],
            'position' => 1,
            'answered_at' => now(),
        ]);

        LearningQuestionSchedule::query()->create([
            'user_id' => $owner->id,
            'question_id' => 'laravel-eloquent-001',
            'domain' => 'laravel',
            'interval_days' => 1,
            'easiness' => 2.5,
            'repetitions' => 0,
            'lapses' => 1,
            'due_at' => now(),
        ]);

        LearningAiQuestion::query()->create([
            'user_id' => $owner->id,
            'question_text' => '古い質問',
            'user_prompt' => '消して',
            'status' => LearningAiQuestion::STATUS_DONE,
            'ai_answer' => '古い回答',
        ]);

        $this->actingAs($owner)
            ->postJson(route('learning.reset'))
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertDatabaseCount('learning_attempts', 0);
        $this->assertDatabaseCount('learning_attempt_answers', 0);
        $this->assertDatabaseCount('learning_question_schedules', 0);
        $this->assertDatabaseCount('learning_ai_questions', 0);
    }

    public function test_attempt_accepts_unknown_choice(): void
    {
        $owner = User::factory()->create([
            'role' => User::ROLE_OWNER,
        ]);

        $this->actingAs($owner)
            ->postJson(route('learning.attempts.store'), [
                'client_uuid' => 'bbbbbbbb-bbbb-4bbb-8bbb-bbbbbbbbbbbb',
                'genre' => 'laravel',
                'mode' => 'balanced',
                'answers' => [
                    [
                        'question_id' => 'laravel-eloquent-001',
                        'choice_id' => 'unknown',
                        'is_correct' => false,
                        'tags' => ['n+1'],
                    ],
                ],
            ])
            ->assertCreated();

        $this->assertDatabaseHas('learning_attempt_answers', [
            'question_id' => 'laravel-eloquent-001',
            'choice_id' => 'unknown',
            'is_correct' => false,
        ]);
    }
}
