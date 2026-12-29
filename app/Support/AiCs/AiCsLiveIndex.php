<?php

declare(strict_types=1);

namespace App\Support\AiCs;

use App\Enums\ProductKind;
use App\Jobs\AiCsReindexJob;
use App\Models\AiCs\AiCsChunk;
use App\Models\AiCs\AiCsFaq;
use App\Models\Cms\CmsArticle;
use App\Models\Cms\CmsPage;
use App\Models\Cms\CmsProduct;
use App\Models\Cms\CmsProfile;
use App\Models\Forum\ForumMembershipPlan;
use App\Models\Landing\LandingPage;
use App\Models\Shop\Product;
use App\Models\Shop\ShopArticle;
use App\Support\AppModules;
use App\Support\Forum\ForumSettings;
use App\Support\FrontLocale;
use App\Support\TableExists;
use Illuminate\Support\Facades\Cache;
use Jalen\FilamentTheme\Foundation\Models\SiteSetting;

final class AiCsLiveIndex
{
    public static function ensureForAsk(): void
    {
        $key = self::cacheKey();
        if (Cache::get($key) === '1') {
            return;
        }

        if (! self::hasLiveChunks()) {
            self::rebuild();
            self::markFresh();

            return;
        }

        self::queueRebuild();
    }

    public static function forget(): void
    {
        foreach (FrontLocale::codes() as $locale) {
            Cache::forget('ai-cs-live-'.$locale);
        }
        self::rebuild();
        self::markFresh();
    }

    public static function markFresh(): void
    {
        $ttl = max(10, (int) config('ai-cs.live_index_ttl', 60));
        Cache::put(self::cacheKey(), '1', $ttl);
        Cache::forget('ai-cs-reindex-lock');
    }

    public static function queueRebuild(): void
    {
        if (! Cache::add('ai-cs-reindex-lock', '1', 30)) {
            return;
        }

        AiCsReindexJob::dispatch()->afterResponse();
    }

    private static function cacheKey(): string
    {
        return 'ai-cs-live-'.app()->getLocale();
    }

    private static function hasLiveChunks(): bool
    {
        if (! TableExists::has('ai_cs_chunks')) {
            return false;
        }

        $locale = FrontLocale::normalize(app()->getLocale());

        return AiCsChunk::query()
            ->whereNull('document_id')
            ->where('source_type', '!=', 'document')
            ->where('is_searchable', true)
            ->where('locale', $locale)
            ->exists();
    }

    public static function rebuild(): void
    {
        if (! TableExists::has('ai_cs_chunks')) {
            return;
        }

        $locale = FrontLocale::normalize(app()->getLocale());
        $keep = [];
        foreach (self::sources($locale) as $source) {
            foreach (AiCsChunker::split($source['body'], $source['heading']) as $i => $chunk) {
                $key = $source['type'].':'.$source['id'].':'.$locale.':'.$i;
                $keep[] = $key;
                $heading = $chunk['heading'] !== '' ? $chunk['heading'] : $source['heading'];
                $row = AiCsChunk::query()->firstOrNew(['source_key' => $key]);
                $changed = ! $row->exists || (string) $row->heading !== $heading || (string) $row->body !== $chunk['body'];
                $row->fill([
                    'document_id' => null,
                    'source_type' => $source['type'],
                    'source_id' => $source['id'],
                    'heading' => $heading,
                    'body' => $chunk['body'],
                    'locale' => $locale,
                    'is_searchable' => true,
                ]);
                if ($changed) {
                    $row->embedding = null;
                    $row->embedding_model = null;
                }
                $row->save();
            }
        }

        AiCsChunk::query()
            ->whereNull('document_id')
            ->where('source_type', '!=', 'document')
            ->where(function ($query) use ($locale): void {
                $query->where('locale', $locale)->orWhereNull('locale');
            })
            ->when($keep !== [], fn ($query) => $query->whereNotIn('source_key', $keep))
            ->update(['is_searchable' => false, 'embedding' => null]);

        AiCsVectorStore::fillMissing();
    }

    /**
     * @return list<array{type: string, id: int, heading: string, body: string}>
     */
    private static function sources(string $locale): array
    {
        $out = [];
        self::pushFaqs($out, $locale);
        self::pushSite($out);
        if (AppModules::enabled('cms')) {
            self::pushCms($out);
        }
        if (AppModules::enabled('landing') && TableExists::has('landing_pages')) {
            self::pushLanding($out);
        }
        if (AppModules::hasStorefront()) {
            self::pushShop($out);
        }
        if (AppModules::hasForum()) {
            self::pushForumRules($out);
        }

        return $out;
    }

    /**
     * @param  list<array{type: string, id: int, heading: string, body: string}>  $out
     */
    private static function pushFaqs(array &$out, string $locale): void
    {
        if (! TableExists::has('ai_cs_faqs')) {
            return;
        }
        AiCsFaq::query()->enabled()->orderBy('sort')->orderBy('id')->chunkById(50, function ($rows) use (&$out, $locale): void {
            foreach ($rows as $faq) {
                $q = $faq->localized('question', $locale);
                $a = $faq->localized('answer', $locale);
                $out[] = [
                    'type' => 'faq',
                    'id' => (int) $faq->id,
                    'heading' => $q,
                    'body' => $q."\n".$a,
                ];
            }
        });
    }

    /**
     * @param  list<array{type: string, id: int, heading: string, body: string}>  $out
     */
    private static function pushSite(array &$out): void
    {
        $site = SiteSetting::current();
        $body = trim(implode("\n", array_filter([
            (string) $site->brandName(''),
            $site->phone ? '电话 '.$site->phone : '',
            $site->email ? '邮箱 '.$site->email : '',
            (string) $site->contact_note,
        ])));
        if ($body !== '') {
            $out[] = ['type' => 'site', 'id' => 1, 'heading' => '联系方式', 'body' => $body];
        }
    }

    /**
     * @param  list<array{type: string, id: int, heading: string, body: string}>  $out
     */
    private static function pushCms(array &$out): void
    {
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
                    $out[] = self::row('cms_page', (int) $page->id, (string) $page->t('title', $page->title), (string) $page->t('excerpt', $page->excerpt), (string) $page->t('body', $page->body));
                }
            });
        }
        if (TableExists::has('cms_products')) {
            CmsProduct::query()->published()->reorder()->orderBy('id')->chunkById(40, function ($rows) use (&$out): void {
                foreach ($rows as $product) {
                    $out[] = self::row('cms_product', (int) $product->id, (string) $product->t('title', $product->title), (string) $product->t('excerpt', $product->excerpt), (string) $product->t('body', $product->body));
                }
            });
        }
        if (TableExists::has('cms_articles')) {
            CmsArticle::query()->published()->reorder()->orderBy('id')->chunkById(40, function ($rows) use (&$out): void {
                foreach ($rows as $article) {
                    $out[] = self::row('cms_article', (int) $article->id, (string) $article->t('title', $article->title), (string) $article->t('excerpt', $article->excerpt), (string) $article->t('body', $article->body));
                }
            });
        }
    }

    /**
     * @param  list<array{type: string, id: int, heading: string, body: string}>  $out
     */
    private static function pushLanding(array &$out): void
    {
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
    }

    /**
     * @param  list<array{type: string, id: int, heading: string, body: string}>  $out
     */
    private static function pushShop(array &$out): void
    {
        if (TableExists::has('shop_articles')) {
            ShopArticle::query()->visible()->orderBy('id')->chunkById(40, function ($rows) use (&$out): void {
                foreach ($rows as $article) {
                    $out[] = self::row('shop_article', (int) $article->id, (string) $article->title, (string) $article->excerpt, (string) $article->body);
                }
            });
        }
        if (! TableExists::has('products')) {
            return;
        }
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

    /**
     * @param  list<array{type: string, id: int, heading: string, body: string}>  $out
     */
    private static function pushForumRules(array &$out): void
    {
        $lines = [
            '发帖、回复、签到可获得论坛积分和经验。',
            '付费帖未购买只能看预览，正文不会提供给客服。',
            '会员套餐可享受对应折扣和阅读权益。',
        ];
        if (class_exists(ForumSettings::class)) {
            $lines[] = '积分抵现：'.(ForumSettings::bool('credit_redeem_enabled') ? '已开启' : '未开启');
        }
        if (TableExists::has('forum_membership_plans')) {
            ForumMembershipPlan::query()->where('is_active', true)->orderBy('id')->chunkById(20, function ($rows) use (&$lines): void {
                foreach ($rows as $plan) {
                    $lines[] = '会员套餐 '.$plan->t('name', $plan->name).'，'.$plan->duration_days.' 天';
                }
            });
        }
        $out[] = ['type' => 'forum_rule', 'id' => 1, 'heading' => '社区规则', 'body' => implode("\n", $lines)];
    }

    /**
     * @return array{type: string, id: int, heading: string, body: string}
     */
    private static function row(string $type, int $id, string $title, string $excerpt, string $body): array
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
