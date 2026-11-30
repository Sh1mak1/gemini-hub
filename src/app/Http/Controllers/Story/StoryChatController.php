<?php

namespace App\Http\Controllers\Story;

use App\Http\Controllers\Controller;
use App\Models\StoryChat;
use App\Models\StoryJob;
use App\Models\StoryMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StoryChatController extends Controller
{
    public function ui(): View
    {
        return view('story.chat');
    }

    public function index(): JsonResponse
    {
        $chats = StoryChat::query()
            ->withCount('messages')
            ->orderByDesc('updated_at')
            ->get()
            ->map(function (StoryChat $chat) {
                $previewSource = trim((string) ($chat->first_user_text ?? ''));
                $preview = $previewSource === ''
                    ? null
                    : mb_strimwidth($previewSource, 0, 120, '…', 'UTF-8');

                return [
                    'id' => $chat->id,
                    'title' => $chat->title,
                    'kind' => $this->templateKindFromId($chat->story_chat_id ?: $chat->id),
                    'preview' => $preview,
                    'updated_at' => $chat->updated_at?->utc()->format('Y-m-d\TH:i:s\Z'),
                    'message_count' => $chat->messages_count,
                ];
            })
            ->values()
            ->all();

        return response()->json(['chats' => $chats]);
    }

    private function templateKindFromId(string $id): string
    {
        if ($id === 'demo' || str_starts_with($id, 'demo_')) {
            return 'demo';
        }

        return 'writer';
    }

    public function store(Request $request): JsonResponse
    {
        $template = $request->input('template');

        if (is_string($template) && $template !== '') {
            if (! in_array($template, ['writer', 'demo'], true)) {
                return response()->json(['error' => 'invalid template'], 400);
            }

            $id = $template.'_'.bin2hex(random_bytes(4));
            $title = (string) ($request->input('title') ?: ($template.' '.now()->timezone('Asia/Tokyo')->format('m/d H:i')));
            $storyChatId = $id;
        } else {
            $id = (string) ($request->input('id') ?: ('chat-'.bin2hex(random_bytes(4))));
            $title = (string) ($request->input('title') ?: $id);
            $storyChatId = (string) ($request->input('story_chat_id') ?: $id);
        }

        if (! preg_match('/^[a-zA-Z0-9_-]{1,64}$/', $id)) {
            return response()->json(['error' => 'invalid chat id'], 400);
        }

        if (StoryChat::query()->whereKey($id)->exists()) {
            return response()->json(['error' => 'chat exists'], 409);
        }

        $chat = StoryChat::query()->create([
            'id' => $id,
            'title' => $title,
            'story_chat_id' => $storyChatId,
        ]);

        return response()->json(['chat' => $chat->toApiArray()], 201);
    }

    public function show(string $chat): JsonResponse
    {
        if (! preg_match('/^[a-zA-Z0-9_-]{1,64}$/', $chat)) {
            return response()->json(['error' => 'invalid chat id'], 400);
        }

        $model = StoryChat::query()->with('messages')->find($chat);

        if ($model === null) {
            return response()->json(['error' => 'not found'], 404);
        }

        return response()->json(['chat' => $model->toApiArray()]);
    }

    public function storeMessage(Request $request, string $chat): JsonResponse
    {
        if (! preg_match('/^[a-zA-Z0-9_-]{1,64}$/', $chat)) {
            return response()->json(['error' => 'invalid chat id'], 400);
        }

        $text = trim((string) $request->input('text', ''));

        if ($text === '') {
            return response()->json(['error' => 'text required'], 422);
        }

        [$job, $chatModel] = DB::transaction(function () use ($chat, $text) {
            $chatModel = StoryChat::query()->lockForUpdate()->find($chat);

            if ($chatModel === null) {
                $chatModel = StoryChat::query()->create([
                    'id' => $chat,
                    'title' => $chat,
                    'story_chat_id' => $chat,
                ]);
            }

            if ($chatModel->first_user_text === null || trim((string) $chatModel->first_user_text) === '') {
                $chatModel->first_user_text = $text;
                $chatModel->save();
            }

            $userAt = now();
            $assistantAt = $userAt->copy()->addSecond();
            $userMessageId = 'm_'.bin2hex(random_bytes(6));
            $jobId = 'job_'.bin2hex(random_bytes(8));

            StoryMessage::query()->create([
                'id' => $userMessageId,
                'chat_id' => $chatModel->id,
                'role' => 'user',
                'text' => $text,
                'created_at' => $userAt,
            ]);

            $job = StoryJob::query()->create([
                'id' => $jobId,
                'chat_id' => $chatModel->id,
                'story_chat_id' => $chatModel->story_chat_id ?: $chatModel->id,
                'user_message_id' => $userMessageId,
                'user_text' => $text,
                'status' => 'pending',
                'assistant_text' => null,
                'error' => null,
                'claimed_at' => null,
                'completed_at' => null,
            ]);
            $job->refresh();

            StoryMessage::query()->create([
                'id' => 'm_'.bin2hex(random_bytes(6)),
                'chat_id' => $chatModel->id,
                'role' => 'assistant',
                'text' => '',
                'job_id' => $jobId,
                'status' => 'pending',
                'created_at' => $assistantAt,
            ]);

            $chatModel->touch();
            $chatModel->load('messages');

            return [$job, $chatModel];
        });

        return response()->json([
            'job' => $job->toApiArray(),
            'chat' => $chatModel->toApiArray(),
        ], 202);
    }

    public function showJob(string $job): JsonResponse
    {
        if (! preg_match('/^[a-zA-Z0-9_]+$/', $job)) {
            return response()->json(['error' => 'not found'], 404);
        }

        $model = StoryJob::query()->find($job);

        if ($model === null) {
            return response()->json(['error' => 'not found'], 404);
        }

        return response()->json(['job' => $model->toApiArray()]);
    }
}
