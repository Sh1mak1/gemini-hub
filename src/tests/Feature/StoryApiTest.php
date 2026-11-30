<?php

namespace Tests\Feature;

use App\Models\StoryChat;
use App\Models\StoryJob;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoryApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'story.worker_token' => 'test-story-worker',
        ]);
    }

    public function test_guest_cannot_open_story_ui(): void
    {
        $guest = User::factory()->create(['role' => User::ROLE_GUEST]);

        $this->actingAs($guest)
            ->get('/story')
            ->assertRedirect(route('debug.contact'));
    }

    public function test_unauthenticated_cannot_open_story_ui(): void
    {
        $this->get('/story')->assertRedirect(route('login'));
    }

    public function test_owner_can_open_story_ui(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_OWNER]);

        $this->actingAs($owner)->get('/story')->assertOk();
    }

    public function test_user_api_requires_owner_session(): void
    {
        $this->getJson('/story/api/chats')->assertUnauthorized();

        $guest = User::factory()->create(['role' => User::ROLE_GUEST]);
        $this->actingAs($guest)->getJson('/story/api/chats')->assertForbidden();
    }

    public function test_message_creates_pending_job_and_worker_can_claim_complete(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_OWNER]);

        $create = $this->actingAs($owner)
            ->postJson('/story/api/chats', [
                'id' => 'demo',
                'title' => 'demo',
                'story_chat_id' => 'demo',
            ]);

        $create->assertCreated();

        $post = $this->actingAs($owner)
            ->postJson('/story/api/chats/demo/messages', ['text' => 'こんにちは']);

        $post->assertStatus(202);
        $jobId = $post->json('job.id');
        $this->assertNotEmpty($jobId);
        $this->assertSame('pending', $post->json('job.status'));
        $this->assertDatabaseHas('story_jobs', [
            'id' => $jobId,
            'status' => 'pending',
            'user_text' => 'こんにちは',
        ]);

        $claim = $this->withHeaders(['X-Worker-Token' => 'test-story-worker'])
            ->postJson('/story/api/worker/claim');

        $claim->assertOk();
        $this->assertSame($jobId, $claim->json('job.id'));
        $this->assertSame('running', $claim->json('job.status'));

        $emptyClaim = $this->withHeaders(['X-Worker-Token' => 'test-story-worker'])
            ->postJson('/story/api/worker/claim');
        $emptyClaim->assertOk();
        $this->assertNull($emptyClaim->json('job'));

        $complete = $this->withHeaders(['X-Worker-Token' => 'test-story-worker'])
            ->postJson('/story/api/worker/jobs/'.$jobId.'/complete', [
                'ok' => true,
                'assistant_text' => '了解です。',
            ]);

        $complete->assertOk();
        $this->assertSame('done', $complete->json('job.status'));

        $chat = $this->actingAs($owner)
            ->getJson('/story/api/chats/demo');

        $chat->assertOk();
        $messages = $chat->json('chat.messages');
        $this->assertCount(2, $messages);
        $this->assertSame('了解です。', $messages[1]['text']);
        $this->assertSame('done', $messages[1]['status']);
    }

    public function test_auto_creates_chat_on_first_message(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_OWNER]);
        $this->assertNull(StoryChat::query()->find('writer'));

        $post = $this->actingAs($owner)
            ->postJson('/story/api/chats/writer/messages', ['text' => '次の一幕']);

        $post->assertStatus(202);
        $this->assertDatabaseHas('story_chats', [
            'id' => 'writer',
            'story_chat_id' => 'writer',
        ]);
        $this->assertInstanceOf(StoryJob::class, StoryJob::query()->first());
    }

    public function test_store_with_template_creates_prefixed_instance_id(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_OWNER]);

        $create = $this->actingAs($owner)
            ->postJson('/story/api/chats', ['template' => 'writer']);

        $create->assertCreated();
        $id = $create->json('chat.id');
        $this->assertNotEmpty($id);
        $this->assertStringStartsWith('writer_', $id);
        $this->assertSame($id, $create->json('chat.story_chat_id'));
        $this->assertDatabaseHas('story_chats', [
            'id' => $id,
            'story_chat_id' => $id,
        ]);
    }

    public function test_store_rejects_unknown_template(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_OWNER]);

        $this->actingAs($owner)
            ->postJson('/story/api/chats', ['template' => 'unknown'])
            ->assertStatus(400);
    }

    public function test_chat_index_preview_uses_first_user_message(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_OWNER]);

        $create = $this->actingAs($owner)
            ->postJson('/story/api/chats', ['template' => 'writer']);
        $create->assertCreated();
        $id = $create->json('chat.id');

        $this->actingAs($owner)
            ->postJson('/story/api/chats/'.$id.'/messages', ['text' => '最初の指示です'])
            ->assertStatus(202);

        $this->actingAs($owner)
            ->postJson('/story/api/chats/'.$id.'/messages', ['text' => '二通目の指示'])
            ->assertStatus(202);

        $list = $this->actingAs($owner)->getJson('/story/api/chats');
        $list->assertOk();
        $chat = collect($list->json('chats'))->firstWhere('id', $id);
        $this->assertNotNull($chat);
        $this->assertSame('writer', $chat['kind']);
        $this->assertSame('最初の指示です', $chat['preview']);
    }
}
