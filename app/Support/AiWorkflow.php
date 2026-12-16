<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

final class AiWorkflow
{
    /**
     * @return list<array{id: string, title: string, blurb: string}>
     */
    public static function accelerators(): array
    {
        $ids = ['agents', 'change-map', 'skills', 'prompts', 'gate', 'boundary'];
        $out = [];

        foreach ($ids as $id) {
            $out[] = [
                'id' => $id,
                'title' => __('front.ai.accelerators.'.$id.'.title'),
                'blurb' => __('front.ai.accelerators.'.$id.'.blurb'),
            ];
        }

        return $out;
    }

    /**
     * @return list<array{slug: string, title: string, summary: string, body: string}>
     */
    public static function examples(): array
    {
        $slugs = ['add-page', 'add-resource', 'rebrand'];
        $out = [];

        foreach ($slugs as $slug) {
            $out[] = [
                'slug' => $slug,
                'title' => __('front.ai.examples.'.$slug.'.title'),
                'summary' => __('front.ai.examples.'.$slug.'.summary'),
                'body' => self::examplePrompt($slug),
            ];
        }

        return $out;
    }

    public static function examplePrompt(string $slug): string
    {
        $path = resource_path('ai-prompts/examples/'.$slug.'.md');

        if (! File::isFile($path)) {
            return '';
        }

        return trim((string) File::get($path));
    }

    public static function sourceMarkdown(): string
    {
        $path = resource_path('ai-prompts/_workflow.md');

        if (! File::isFile($path)) {
            return '';
        }

        return trim((string) File::get($path));
    }
}
