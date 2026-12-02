<?php

namespace App\Console\Commands;

use App\Models\LearningAiQuestion;
use App\Models\LearningAttempt;
use App\Models\LearningQuestionSchedule;
use App\Models\User;
use Illuminate\Console\Command;

class LearningResetCommand extends Command
{
    protected $signature = 'learning:reset {--user= : User ID to reset. Omit to reset all owners.}';

    protected $description = 'Reset learning schedules, attempts, and AI Q&A for a user';

    public function handle(): int
    {
        $userId = $this->option('user');

        $query = User::query()->where('role', User::ROLE_OWNER);
        if ($userId !== null && $userId !== '') {
            $query->whereKey((int) $userId);
        }

        $users = $query->get();
        if ($users->isEmpty()) {
            $this->warn('No matching users.');

            return self::SUCCESS;
        }

        foreach ($users as $user) {
            $attempts = LearningAttempt::query()->where('user_id', $user->id)->count();
            $schedules = LearningQuestionSchedule::query()->where('user_id', $user->id)->count();
            $ai = LearningAiQuestion::query()->where('user_id', $user->id)->count();

            LearningAttempt::query()->where('user_id', $user->id)->delete();
            LearningQuestionSchedule::query()->where('user_id', $user->id)->delete();
            LearningAiQuestion::query()->where('user_id', $user->id)->delete();

            $this->info("Reset user #{$user->id}: attempts={$attempts}, schedules={$schedules}, ai={$ai}");
        }

        return self::SUCCESS;
    }
}
