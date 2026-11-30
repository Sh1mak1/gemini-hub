<?php

namespace Tests\Feature;

use App\Models\StoryChat;
use App\Models\StoryJob;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoryApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'story.auth_token' => 'test-story-user',
            'story.worker_token' => 'test-story-worker',
        ]);
    }

    public function test_ui_is_reachable_without_token(): void
    {
        $this->get('/story')->assertOk();
    }

    public function test_user_api_requires_token(): void
    {
        $this->getJson('/story/api/chats')->assertStatus(401);
    }

    public function test_message_creates_pending_job_and_worker_can_claim_complete(): void
    {
        $create = $this->withToken('test-story-user')
            ->postJson('/story/api/chats', [
                'id' => 'demo',
                'title' => 'demo',
                'story_chat_id' => 'demo',
            ]);

        $create->assertCreated();

        $post = $this->withToken('test-story-user')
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

        $chat = $this->withToken('test-story-user')
            ->getJson('/story/api/chats/demo');

        $chat->assertOk();
        $messages = $chat->json('chat.messages');
        $this->assertCount(2, $messages);
        $this->assertSame('了解です。', $messages[1]['text']);
        $this->assertSame('done', $messages[1]['status']);
    }

    public function test_auto_creates_chat_on_first_message(): void
    {
        $this->assertNull(StoryChat::query()->find('writer'));

        $post = $this->withToken('test-story-user')
            ->postJson('/story/api/chats/writer/messages', ['text' => '次の一幕']);

        $post->assertStatus(202);
        $this->assertDatabaseHas('story_chats', [
            'id' => 'writer',
            'story_chat_id' => 'writer',
        ]);
        $this->assertInstanceOf(StoryJob::class, StoryJob::query()->first());
    }
}
