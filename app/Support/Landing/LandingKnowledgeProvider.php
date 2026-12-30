<?php

declare(strict_types=1);

namespace App\Support\Landing;

use App\Contracts\AiCs\KnowledgeSourceProvider;
use App\Models\Landing\LandingPage;
use App\Support\AiCs\AiCsPlainText;
use App\Support\AppModules;
use App\Support\TableExists;

final class LandingKnowledgeProvider implements KnowledgeSourceProvider
{
    /** @return list<array{type: string, id: int, heading: string, body: string}> */
    public function collect(string $locale): array
    {
        if (! AppModules::enabled('landing') || ! TableExists::has('landing_pages')) {
            return [];
        }

        $out = [];
        LandingPage::query()->published()->reorder()->orderBy('id')->chunkById(20, function ($rows) use (&$out): void {
            foreach ($rows as $page) {
                $bits = [(string) $page->t('title', $page->title)];
                $blocks = $page->block('hero');
                if (is_array($blocks)) {
                    $bits[] = AiCsPlainText::fromHtml(json_encode($blocks, JSON_UNESCAPED_UNICODE) ?: '');
                }
                $out[] = [
                    'type' => 'landing',
                    'id' => (int) $page->id,
                    'heading' => (string) $page->t('title', $page->title),
                    'body' => AiCsPlainText::clip(implode("\n", $bits), 2400),
                ];
            }
        });

        return $out;
    }
}
