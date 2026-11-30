<?php

namespace App\Services\Learning;

use Illuminate\Support\Facades\File;
use RuntimeException;

class LearningQuestionBank
{
    public const DOMAINS = ['laravel', 'react', 'aws'];

    /**
     * @return array<string, list<array<string, mixed>>>
     */
    public function questionsByDomain(): array
    {
        $byDomain = [];

        foreach (self::DOMAINS as $domain) {
            $byDomain[$domain] = $this->loadDomain($domain);
        }

        return $byDomain;
    }

    /**
     * @return array<string, list<array<string, mixed>>>
     */
    public function questionsByGenre(): array
    {
        $byDomain = $this->questionsByDomain();
        $all = array_values(array_merge(
            $byDomain['laravel'],
            $byDomain['react'],
            $byDomain['aws'],
        ));

        return [
            'laravel' => $byDomain['laravel'],
            'react' => $byDomain['react'],
            'aws' => $byDomain['aws'],
            'all' => $all,
        ];
    }

    /**
     * @return list<array{id: string, label: string, note: string, size: int, available: bool}>
     */
    public function genres(): array
    {
        $byGenre = $this->questionsByGenre();

        return [
            $this->genre('laravel', 'Laravel', 'Laravel の問題セットです。', $byGenre['laravel']),
            $this->genre('react', 'React', 'React の問題セットです。', $byGenre['react']),
            $this->genre('aws', 'AWS', 'AWS の問題セットです。', $byGenre['aws']),
            $this->genre('all', 'オールジャンル', 'Laravel / React / AWS をまとめて出題します。', $byGenre['all']),
        ];
    }

    /**
     * @return array{version: string, genres: list<array{id: string, label: string, note: string, size: int, available: bool}>}
     */
    public function catalog(): array
    {
        return [
            'version' => $this->version(),
            'genres' => $this->genres(),
        ];
    }

    public function version(): string
    {
        $times = [];

        foreach (self::DOMAINS as $domain) {
            $path = $this->domainPath($domain);
            if (File::exists($path)) {
                $times[] = File::lastModified($path);
            }
        }

        return $times === [] ? '0' : (string) max($times);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function loadDomain(string $domain): array
    {
        $path = $this->domainPath($domain);

        if (! File::exists($path)) {
            throw new RuntimeException("Learning pack missing for [{$domain}].");
        }

        /** @var list<array<string, mixed>> $questions */
        $questions = json_decode(File::get($path), true, 512, JSON_THROW_ON_ERROR);

        return $questions;
    }

    private function domainPath(string $domain): string
    {
        return public_path("learning/packs/{$domain}.json");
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
}
