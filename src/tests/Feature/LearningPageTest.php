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

    public function test_owner_can_open_learning_with_genre_selection(): void
    {
        $owner = User::factory()->create([
            'role' => User::ROLE_OWNER,
        ]);

        $this->actingAs($owner)
            ->get(route('learning.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Learning/Index')
                ->has('genres', 4)
                ->where('genres.0.id', 'laravel')
                ->where('genres.0.available', true)
                ->where('genres.0.size', 10)
                ->where('genres.1.id', 'react')
                ->where('genres.1.available', false)
                ->where('genres.2.id', 'aws')
                ->where('genres.2.available', false)
                ->where('genres.3.id', 'all')
                ->where('genres.3.available', true)
                ->where('genres.3.size', 10)
                ->has('questionsByGenre.laravel', 10)
                ->has('questionsByGenre.react', 0)
                ->has('questionsByGenre.aws', 0)
                ->has('questionsByGenre.all', 10)
                ->where('questionsByGenre.laravel.0.id', 'laravel-eloquent-001')
                ->has('packVersion')
                ->has('summaries')
                ->has('defaultSetSize')
                ->where('aiUnreadCount', 0)
            );
    }
}
