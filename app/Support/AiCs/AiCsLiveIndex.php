<?php

declare(strict_types=1);

namespace App\Support\AiCs;

use App\Contracts\AiCs\KnowledgeSourceProvider;
use App\Jobs\AiCsReindexJob;
use App\Models\AiCs\AiCsChunk;
use App\Models\AiCs\AiCsFaq;
use App\Support\FrontLocale;
use App\Support\TableExists;
use Illuminate\Support\Facades\Cache;
use Jalen\FilamentTheme\Foundation\Models\SiteSetting;

final class AiCsLiveIndex
{
    public const PROVIDER_TAG = 'aics.knowledge_sources';

    public static function ensureForAsk(): void
    {
        $key = self::cacheKey();
        if (Cache::get($key) === '1') {
            return;
        }

        if (! self::hasLiveChunks()) {
            // 避免冷启动同步重建阻塞用户问询请求：立即入队重建，当前请求降级走 FAQ/既有知识块。
            self::queueRebuild();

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

        if (config('queue.default') === 'sync') {
            AiCsReindexJob::dispatch()->afterResponse();
        } else {
            AiCsReindexJob::dispatch();
        }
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

        /** @var iterable<KnowledgeSourceProvider> $providers */
        $providers = app()->tagged(self::PROVIDER_TAG);
        foreach ($providers as $provider) {
            array_push($out, ...$provider->collect($locale));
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
}
