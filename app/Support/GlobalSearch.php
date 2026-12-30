<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Cms\CmsArticle;
use App\Models\Forum\ForumThread;
use App\Models\Shop\Product;

/**
 * 基于 Laravel Scout（默认 database 驱动）的跨模块统一检索服务。
 */
final class GlobalSearch
{
    /**
     * @return array{products: list<array{id: int, title: string, url: string}>, threads: list<array{id: int, title: string, url: string}>, articles: list<array{id: int, title: string, url: string}>}
     */
    public static function search(string $keyword, int $limit = 10): array
    {
        $keyword = trim($keyword);
        $limit = max(1, min($limit, 50));

        $result = [
            'products' => [],
            'threads' => [],
            'articles' => [],
        ];

        if ($keyword === '') {
            return $result;
        }

        if (AppModules::enabled('shop')) {
            $result['products'] = Product::search($keyword)
                ->take($limit)
                ->get()
                ->filter(fn (Product $product): bool => (bool) $product->is_visible)
                ->map(fn (Product $product): array => [
                    'id' => (int) $product->id,
                    'title' => (string) $product->name,
                    'url' => url('/products/'.($product->slug ?: $product->id)),
                ])
                ->values()
                ->all();
        }

        if (AppModules::enabled('forum')) {
            $result['threads'] = ForumThread::search($keyword)
                ->take($limit)
                ->get()
                ->filter(fn (ForumThread $thread): bool => $thread->status === ForumThread::PUBLISHED)
                ->map(fn (ForumThread $thread): array => [
                    'id' => (int) $thread->id,
                    'title' => (string) $thread->title,
                    'url' => url('/forum/t/'.$thread->id),
                ])
                ->values()
                ->all();
        }

        if (AppModules::enabled('cms')) {
            $result['articles'] = CmsArticle::search($keyword)
                ->take($limit)
                ->get()
                ->filter(fn (CmsArticle $article): bool => $article->status === 'published')
                ->map(fn (CmsArticle $article): array => [
                    'id' => (int) $article->id,
                    'title' => (string) $article->title,
                    'url' => url('/news/'.($article->slug ?: $article->id)),
                ])
                ->values()
                ->all();
        }

        return $result;
    }
}
