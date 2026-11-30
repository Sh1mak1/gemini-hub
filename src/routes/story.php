<?php

use App\Http\Controllers\Story\StoryChatController;
use App\Http\Controllers\Story\StoryWorkerController;
use Illuminate\Support\Facades\Route;

Route::get('/', [StoryChatController::class, 'ui']);

Route::middleware('story.user')->prefix('api')->group(function (): void {
    Route::get('/chats', [StoryChatController::class, 'index']);
    Route::post('/chats', [StoryChatController::class, 'store']);
    Route::get('/chats/{chat}', [StoryChatController::class, 'show']);
    Route::post('/chats/{chat}/messages', [StoryChatController::class, 'storeMessage']);
    Route::get('/jobs/{job}', [StoryChatController::class, 'showJob']);
});

Route::middleware('story.worker')->prefix('api/worker')->group(function (): void {
    Route::post('/claim', [StoryWorkerController::class, 'claim']);
    Route::post('/jobs/{job}/complete', [StoryWorkerController::class, 'complete']);
});
