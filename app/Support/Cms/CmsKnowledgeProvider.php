<?php

declare(strict_types=1);

namespace App\Support\Cms;

use App\Contracts\AiCs\KnowledgeSourceProvider;
use App\Models\Cms\CmsArticle;
use App\Models\Cms\CmsPage;
use App\Models\Cms\CmsProduct;
use App\Models\Cms\CmsProfile;
use App\Support\AiCs\AiCsPlainText;
use App\Support\AppModules;
use App\Support\TableExists;

final class CmsKnowledgeProvider implements KnowledgeSourceProvider
{
    /** @return list<array{type: string, id: int, heading: string, body: string}> */
    public function collect(string $locale): array
    {
        if (! AppModules::enabled('cms')) {
            return [];
        }

        $out = [];
        if (TableExists::has('cms_profiles')) {
            $profile = CmsProfile::current();
            $body = trim(implode("\n", array_filter([
                AiCsPlainText::fromHtml((string) $profile->t('about_lead', $profile->about_lead)),
                (string) $profile->t('address', $profile->address),
                (string) $profile->hours,
            ])));
            if ($body !== '') {
                $out[] = ['type' => 'cms_profile', 'id' => (int) ($profile->id ?: 1), 'heading' => '官网介绍', 'body' => $body];
            }
        }
        if (TableExists::has('cms_pages')) {
            CmsPage::query()->published()->reorder()->orderBy('id')->chunkById(40, function ($rows) use (&$out): void {
                foreach ($rows as $page) {
                    $out[] = $this->row('cms_page', (int) $page->id, (string) $page->t('title', $page->title), (string) $page->t('excerpt', $page->excerpt), (string) $page->t('body', $page->body));
                }
            });
        }
        if (TableExists::has('cms_products')) {
            CmsProduct::query()->published()->reorder()->orderBy('id')->chunkById(40, function ($rows) use (&$out): void {
                foreach ($rows as $product) {
                    $out[] = $this->row('cms_product', (int) $product->id, (string) $product->t('title', $product->title), (string) $product->t('excerpt', $product->excerpt), (string) $product->t('body', $product->body));
                }
            });
        }
        if (TableExists::has('cms_articles')) {
            CmsArticle::query()->published()->reorder()->orderBy('id')->chunkById(40, function ($rows) use (&$out): void {
                foreach ($rows as $article) {
                    $out[] = $this->row('cms_article', (int) $article->id, (string) $article->t('title', $article->title), (string) $article->t('excerpt', $article->excerpt), (string) $article->t('body', $article->body));
                }
            });
        }

        return $out;
    }

    /** @return array{type: string, id: int, heading: string, body: string} */
    private function row(string $type, int $id, string $title, string $excerpt, string $body): array
    {
        $text = trim($title."\n".AiCsPlainText::fromHtml($excerpt)."\n".AiCsPlainText::fromHtml($body));

        return [
            'type' => $type,
            'id' => $id,
            'heading' => $title,
            'body' => AiCsPlainText::clip($text, 4000),
        ];
    }
}
