<?php

declare(strict_types=1);

namespace App\Support\Shop;

use App\Contracts\AiCs\KnowledgeSourceProvider;
use App\Enums\ProductKind;
use App\Models\Shop\Product;
use App\Models\Shop\ShopArticle;
use App\Support\AiCs\AiCsPlainText;
use App\Support\AppModules;
use App\Support\TableExists;

final class ShopKnowledgeProvider implements KnowledgeSourceProvider
{
    /** @return list<array{type: string, id: int, heading: string, body: string}> */
    public function collect(string $locale): array
    {
        if (! AppModules::hasStorefront()) {
            return [];
        }

        $out = [];
        if (TableExists::has('shop_articles')) {
            ShopArticle::query()->visible()->orderBy('id')->chunkById(40, function ($rows) use (&$out): void {
                foreach ($rows as $article) {
                    $text = trim((string) $article->title."\n".AiCsPlainText::fromHtml((string) $article->excerpt)."\n".AiCsPlainText::fromHtml((string) $article->body));
                    $out[] = [
                        'type' => 'shop_article',
                        'id' => (int) $article->id,
                        'heading' => (string) $article->title,
                        'body' => AiCsPlainText::clip($text, 4000),
                    ];
                }
            });
        }

        if (TableExists::has('products')) {
            Product::query()->where('is_visible', true)->orderBy('id')->chunkById(40, function ($rows) use (&$out): void {
                foreach ($rows as $product) {
                    $kind = (string) ($product->product_kind ?? ProductKind::Physical->value);
                    if ($kind === ProductKind::PaidThread->value || str_starts_with((string) $product->slug, 'forum-thread-')) {
                        continue;
                    }
                    $body = AiCsPlainText::fromHtml((string) $product->description);
                    if ($body === '') {
                        continue;
                    }
                    $out[] = [
                        'type' => 'shop_product',
                        'id' => (int) $product->id,
                        'heading' => (string) $product->name,
                        'body' => $product->name."\n".$body,
                    ];
                }
            });
        }

        return $out;
    }
}
