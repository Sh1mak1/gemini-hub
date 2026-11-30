<?php

use App\Http\Controllers\Story\StoryChatController;
use App\Http\Controllers\Story\StoryWorkerController;
use Illuminate\Support\Facades\Route;

// Owner-only UI + user API (Laravel session). Worker stays token-auth on api stack (no CSRF).
Route::middleware(['web', 'auth', 'verified', 'owner'])
    ->prefix('story')
    ->group(function (): void {
        Route::get('/', [StoryChatController::class, 'ui'])->name('story.ui');

        Route::prefix('api')->group(function (): void {
            Route::get('/chats', [StoryChatController::class, 'index']);
            Route::post('/chats', [StoryChatController::class, 'store']);
            Route::get('/chats/{chat}', [StoryChatController::class, 'show']);
            Route::post('/chats/{chat}/messages', [StoryChatController::class, 'storeMessage']);
            Route::get('/jobs/{job}', [StoryChatController::class, 'showJob']);
        });
    });

Route::middleware(['api', 'story.worker'])
    ->prefix('story/api/worker')
    ->group(function (): void {
        Route::post('/claim', [StoryWorkerController::class, 'claim']);
        Route::post('/jobs/{job}/complete', [StoryWorkerController::class, 'complete']);
    });
