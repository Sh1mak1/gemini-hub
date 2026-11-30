<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LearningPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_cannot_open_learning(): void
    {
        $this->get(route('learning.index'))
            ->assertRedirect(route('login'));
    }

    public function test_guest_cannot_open_learning(): void
    {
        $guest = User::factory()->create([
            'role' => User::ROLE_GUEST,
        ]);

        $this->actingAs($guest)
            ->get(route('learning.index'))
            ->assertRedirect(route('debug.contact'));
    }

    public function test_owner_can_open_learning_with_sample_questions(): void
    {
        $owner = User::factory()->create([
            'role' => User::ROLE_OWNER,
        ]);

        $this->actingAs($owner)
            ->get(route('learning.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Learning/Index')
                ->where('set.id', 'laravel-samples')
                ->where('set.size', 3)
                ->has('questions', 3)
                ->where('questions.0.id', 'laravel-eloquent-001')
            );
    }
}
