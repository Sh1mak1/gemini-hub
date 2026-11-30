<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\File;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

class LearningController extends Controller
{
    private const DOMAINS = ['laravel', 'react', 'aws'];

    public function index(): Response
    {
        $byDomain = [];
        foreach (self::DOMAINS as $domain) {
            $byDomain[$domain] = $this->loadQuestions($domain);
        }

        $allQuestions = array_values(array_merge(
            $byDomain['laravel'],
            $byDomain['react'],
            $byDomain['aws'],
        ));

        $genres = [
            $this->genre('laravel', 'Laravel', 'Laravel の問題セットです。', $byDomain['laravel']),
            $this->genre('react', 'React', 'React の問題セットです。', $byDomain['react']),
            $this->genre('aws', 'AWS', 'AWS の問題セットです。', $byDomain['aws']),
            $this->genre('all', 'オールジャンル', 'Laravel / React / AWS をまとめて出題します。', $allQuestions),
        ];

        return Inertia::render('Learning/Index', [
            'genres' => $genres,
            'questionsByGenre' => [
                'laravel' => $byDomain['laravel'],
                'react' => $byDomain['react'],
                'aws' => $byDomain['aws'],
                'all' => $allQuestions,
            ],
        ]);
    }

    /**
     * @param  list<array<string, mixed>>  $questions
     * @return array{id: string, label: string, note: string, size: int, available: bool}
     */
    private function genre(string $id, string $label, string $note, array $questions): array
    {
        $size = count($questions);

        return [
            'id' => $id,
            'label' => $label,
            'note' => $size > 0
                ? $note
                : $note.' 現在は問題準備中です。',
            'size' => $size,
            'available' => $size > 0,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function loadQuestions(string $domain): array
    {
        $path = resource_path("learning/{$domain}-samples.json");

        if (! File::exists($path)) {
            throw new RuntimeException("Learning sample questions are missing for [{$domain}].");
        }

        /** @var list<array<string, mixed>> $questions */
        $questions = json_decode(File::get($path), true, 512, JSON_THROW_ON_ERROR);

        return $questions;
    }
}
