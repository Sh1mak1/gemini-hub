<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\File;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

class LearningController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Learning/Index', [
            'set' => [
                'id' => 'laravel-samples',
                'title' => 'Laravel サンプル',
                'domain' => 'laravel',
                'size' => 3,
                'note' => '画面動作確認用のサンプル3問です。本セット・弱点解析・間隔反復は次フェーズで追加します。',
            ],
            'questions' => $this->sampleQuestions(),
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function sampleQuestions(): array
    {
        $path = resource_path('learning/laravel-samples.json');

        if (! File::exists($path)) {
            throw new RuntimeException('Learning sample questions are missing.');
        }

        /** @var list<array<string, mixed>> $questions */
        $questions = json_decode(File::get($path), true, 512, JSON_THROW_ON_ERROR);

        return $questions;
    }
}
