<?php

namespace Tests\Feature;

use App\Models\LearningAttempt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LearningAttemptTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_store_learning_attempt(): void
    {
        $owner = User::factory()->create([
            'role' => User::ROLE_OWNER,
        ]);

        $payload = [
            'client_uuid' => '11111111-1111-4111-8111-111111111111',
            'genre' => 'laravel',
            'started_at' => now()->subMinutes(5)->toISOString(),
            'finished_at' => now()->toISOString(),
            'answers' => [
                [
                    'question_id' => 'laravel-eloquent-001',
                    'choice_id' => 'a',
                    'is_correct' => true,
                    'tags' => ['n+1'],
                    'answered_at' => now()->toISOString(),
                ],
                [
                    'question_id' => 'laravel-auth-001',
                    'choice_id' => 'a',
                    'is_correct' => false,
                    'tags' => ['policy'],
                    'answered_at' => now()->toISOString(),
                ],
            ],
        ];

        $this->actingAs($owner)
            ->postJson(route('learning.attempts.store'), $payload)
            ->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('deduped', false);

        $this->assertDatabaseHas('learning_attempts', [
            'user_id' => $owner->id,
            'client_uuid' => '11111111-1111-4111-8111-111111111111',
            'genre' => 'laravel',
            'correct_count' => 1,
            'total_count' => 2,
        ]);

        $this->assertDatabaseCount('learning_attempt_answers', 2);
    }

    public function test_attempt_store_is_idempotent_by_client_uuid(): void
    {
        $owner = User::factory()->create([
            'role' => User::ROLE_OWNER,
        ]);

        $payload = [
            'client_uuid' => '22222222-2222-4222-8222-222222222222',
            'genre' => 'all',
            'answers' => [
                [
                    'question_id' => 'laravel-queue-001',
                    'choice_id' => 'a',
                    'is_correct' => true,
                    'tags' => ['jobs'],
                ],
            ],
        ];

        $this->actingAs($owner)
            ->postJson(route('learning.attempts.store'), $payload)
            ->assertCreated();

        $this->actingAs($owner)
            ->postJson(route('learning.attempts.store'), $payload)
            ->assertOk()
            ->assertJsonPath('deduped', true);

        $this->assertSame(1, LearningAttempt::query()->count());
    }

    public function test_guest_cannot_store_learning_attempt(): void
    {
        $guest = User::factory()->create([
            'role' => User::ROLE_GUEST,
        ]);

        $this->actingAs($guest)
            ->postJson(route('learning.attempts.store'), [
                'client_uuid' => '33333333-3333-4333-8333-333333333333',
                'genre' => 'laravel',
                'answers' => [
                    [
                        'question_id' => 'laravel-eloquent-001',
                        'choice_id' => 'a',
                        'is_correct' => true,
                    ],
                ],
            ])
            ->assertForbidden();
    }
}
