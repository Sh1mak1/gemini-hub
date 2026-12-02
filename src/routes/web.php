<?php

use App\Http\Controllers\ContactGameController;
use App\Http\Controllers\DebugController;
use App\Http\Controllers\LearningController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TourismTestController;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::get('/dashboard', function (Request $request) {
    if ($request->user()?->isGuest()) {
        return redirect()->route('debug.contact');
    }

    return redirect()->route('tasks.index');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::middleware('owner')->group(function () {
        Route::get('/tasks', [TaskController::class, 'index'])->name('tasks.index');
        Route::get('/tasks/{source}/{id}', [TaskController::class, 'show'])
            ->whereIn('source', ['ai', 'fallback'])
            ->whereNumber('id')
            ->name('tasks.show');
        Route::patch('/tasks/{source}/{id}', [TaskController::class, 'update'])
            ->whereIn('source', ['ai', 'fallback'])
            ->whereNumber('id')
            ->name('tasks.update');
        Route::patch('/tasks/{source}/{id}/complete', [TaskController::class, 'complete'])
            ->whereIn('source', ['ai', 'fallback'])
            ->whereNumber('id')
            ->name('tasks.complete');

        Route::get('/learning', [LearningController::class, 'index'])->name('learning.index');
        Route::get('/learning/ai', [LearningController::class, 'aiIndex'])->name('learning.ai.index');
        Route::get('/learning/ai/{learningAiQuestion}', [LearningController::class, 'aiShow'])
            ->whereNumber('learningAiQuestion')
            ->name('learning.ai.show');
        Route::delete('/learning/ai/{learningAiQuestion}', [LearningController::class, 'destroyAi'])
            ->whereNumber('learningAiQuestion')
            ->name('learning.ai.destroy');
        Route::post('/learning/api/sets', [LearningController::class, 'buildSet'])
            ->name('learning.sets.build');
        Route::post('/learning/api/attempts', [LearningController::class, 'storeAttempt'])
            ->name('learning.attempts.store');
        Route::post('/learning/api/reset', [LearningController::class, 'resetProgress'])
            ->name('learning.reset');
        Route::post('/learning/api/ai-questions', [LearningController::class, 'askAi'])
            ->name('learning.ai.ask');

        Route::get('/debug/logs', [DebugController::class, 'logs'])->name('debug.logs');
        Route::get('/debug/logs/entries', [DebugController::class, 'logEntries'])->name('debug.logs.entries');
        Route::get('/debug/database', [DebugController::class, 'database'])->name('debug.database');
        Route::patch('/debug/contact/provider', [ContactGameController::class, 'updateProvider'])->name('debug.contact.provider');
        Route::get('/debug/contact/{contactGame}/debug', [ContactGameController::class, 'debug'])->name('debug.contact.debug');
        Route::patch('/debug/contact/{contactGame}/resource', [ContactGameController::class, 'updateResource'])->name('debug.contact.resource');
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    });

    Route::get('/debug/tourism', [TourismTestController::class, 'index'])->name('debug.tourism');
    Route::post('/debug/tourism', [TourismTestController::class, 'search'])->name('debug.tourism.search');
    Route::get('/debug/contact', [ContactGameController::class, 'index'])->name('debug.contact');
    Route::post('/debug/contact', [ContactGameController::class, 'start'])->name('debug.contact.start');
    Route::post('/debug/contact/{contactGame}/messages', [ContactGameController::class, 'message'])->name('debug.contact.message');
    Route::delete('/debug/contact/{contactGame}', [ContactGameController::class, 'destroy'])->name('debug.contact.reset');

});

require __DIR__.'/auth.php';
