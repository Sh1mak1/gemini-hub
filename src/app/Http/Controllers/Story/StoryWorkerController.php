<?php

namespace App\Http\Controllers\Story;

use App\Http\Controllers\Controller;
use App\Models\StoryChat;
use App\Models\StoryJob;
use App\Models\StoryMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StoryWorkerController extends Controller
{
    public function claim(): JsonResponse
    {
        $job = DB::transaction(function () {
            $pending = StoryJob::query()
                ->where('status', 'pending')
                ->orderBy('created_at')
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if ($pending === null) {
                return null;
            }

            $pending->status = 'running';
            $pending->claimed_at = now();
            $pending->save();

            return $pending;
        });

        return response()->json(['job' => $job?->toApiArray()]);
    }

    public function complete(Request $request, string $job): JsonResponse
    {
        if (! preg_match('/^[a-zA-Z0-9_]+$/', $job)) {
            return response()->json(['error' => 'not found'], 404);
        }

        $result = DB::transaction(function () use ($request, $job) {
            $model = StoryJob::query()->lockForUpdate()->find($job);

            if ($model === null) {
                return null;
            }

            $ok = (bool) $request->boolean('ok');
            $model->status = $ok ? 'done' : 'error';
            $model->assistant_text = $request->input('assistant_text');
            $model->error = $request->input('error');
            $model->completed_at = now();
            $model->save();

            $assistantText = $ok
                ? (string) ($model->assistant_text ?? '')
                : ('エラー: '.($model->error ?? 'unknown'));

            StoryMessage::query()
                ->where('job_id', $model->id)
                ->update([
                    'status' => $model->status,
                    'text' => $assistantText,
                ]);

            StoryChat::query()->whereKey($model->chat_id)->update([
                'updated_at' => now(),
            ]);

            return $model;
        });

        if ($result === null) {
            return response()->json(['error' => 'not found'], 404);
        }

        return response()->json(['job' => $result->toApiArray()]);
    }
}
