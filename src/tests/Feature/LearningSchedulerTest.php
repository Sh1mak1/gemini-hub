<?php

namespace Tests\Feature;

use App\Models\LearningAttempt;
use App\Models\LearningQuestionSchedule;
use App\Models\User;
use App\Services\Learning\LearningSetBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LearningSchedulerTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_build_balanced_set(): void
    {
        $owner = User::factory()->create([
            'role' => User::ROLE_OWNER,
        ]);

        $response = $this->actingAs($owner)
            ->postJson(route('learning.sets.build'), [
                'genre' => 'laravel',
                'mode' => 'balanced',
                'size' => 10,
            ])
            ->assertOk()
            ->assertJsonPath('genre', 'laravel')
            ->assertJsonPath('mode', 'balanced');

        $this->assertGreaterThan(0, count($response->json('questions')));
        $this->assertLessThanOrEqual(10, count($response->json('questions')));
        $this->assertCount(10, $response->json('questions'));
    }

    public function test_storing_attempt_updates_question_schedule(): void
    {
        $owner = User::factory()->create([
            'role' => User::ROLE_OWNER,
        ]);

        $this->actingAs($owner)
            ->postJson(route('learning.attempts.store'), [
                'client_uuid' => 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa',
                'genre' => 'laravel',
                'mode' => 'balanced',
                'answers' => [
                    [
                        'question_id' => 'laravel-eloquent-001',
                        'choice_id' => 'b',
                        'is_correct' => false,
                        'tags' => ['n+1', 'eager-loading'],
                        'answered_at' => now()->toISOString(),
                    ],
                    [
                        'question_id' => 'laravel-auth-001',
                        'choice_id' => 'b',
                        'is_correct' => true,
                        'tags' => ['policy'],
                        'answered_at' => now()->toISOString(),
                    ],
                ],
            ])
            ->assertCreated();

        $wrong = LearningQuestionSchedule::query()
            ->where('user_id', $owner->id)
            ->where('question_id', 'laravel-eloquent-001')
            ->first();

        $correct = LearningQuestionSchedule::query()
            ->where('user_id', $owner->id)
            ->where('question_id', 'laravel-auth-001')
            ->first();

        $this->assertNotNull($wrong);
        $this->assertSame(0, $wrong->repetitions);
        $this->assertSame(0, $wrong->interval_days);
        $this->assertFalse($wrong->last_was_correct);

        $this->assertNotNull($correct);
        $this->assertSame(1, $correct->repetitions);
        $this->assertSame(1, $correct->interval_days);
        $this->assertTrue($correct->last_was_correct);
    }

    public function test_learning_index_includes_summaries(): void
    {
        $owner = User::factory()->create([
            'role' => User::ROLE_OWNER,
        ]);

        $this->actingAs($owner)
            ->get(route('learning.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Learning/Index')
                ->has('summaries.laravel')
                ->has('summaries.laravel.due_count')
                ->has('summaries.laravel.weak_tags')
                ->where('defaultSetSize', LearningSetBuilder::DEFAULT_SIZE)
            );
    }

    public function test_weak_tags_appear_after_wrong_answers(): void
    {
        $owner = User::factory()->create([
            'role' => User::ROLE_OWNER,
        ]);

        $attempt = LearningAttempt::query()->create([
            'user_id' => $owner->id,
            'client_uuid' => 'bbbbbbbb-bbbb-4bbb-8bbb-bbbbbbbbbbbb',
            'genre' => 'laravel',
            'correct_count' => 0,
            'total_count' => 2,
            'finished_at' => now(),
        ]);

        $attempt->answers()->createMany([
            [
                'question_id' => 'laravel-eloquent-001',
                'choice_id' => 'a',
                'is_correct' => false,
                'tags' => ['n+1'],
                'position' => 1,
                'answered_at' => now(),
            ],
            [
                'question_id' => 'laravel-eloquent-001',
                'choice_id' => 'b',
                'is_correct' => false,
                'tags' => ['n+1'],
                'position' => 2,
                'answered_at' => now(),
            ],
        ]);

        $this->actingAs($owner)
            ->get(route('learning.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('summaries.laravel.weak_tags.0.tag', 'n+1')
            );
    }
}
