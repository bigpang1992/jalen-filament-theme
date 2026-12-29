<?php

declare(strict_types=1);

namespace App\Support\AiCs;

use App\Models\AiCs\AiCsChunk;
use App\Support\FrontLocale;
use Illuminate\Database\Eloquent\Builder;

final class AiCsRetriever
{
    /**
     * @return list<array{heading: string, body: string, source: string, score: float}>
     */
    public static function search(string $question): array
    {
        AiCsLiveIndex::ensureForAsk();
        $limit = max(1, (int) config('ai-cs.retrieve_limit', 6));

        return self::mergeHits(self::vectorHits($question, $limit), self::keywordHits($question, $limit), $limit);
    }

    /**
     * @param  list<array{heading: string, body: string, source: string, score: float}>  $vector
     * @param  list<array{heading: string, body: string, source: string, score: float}>  $keyword
     * @return list<array{heading: string, body: string, source: string, score: float}>
     */
    private static function mergeHits(array $vector, array $keyword, int $limit): array
    {
        $out = [];
        $seen = [];
        foreach ([$vector, $keyword] as $group) {
            foreach ($group as $hit) {
                $key = $hit['heading']."\n".$hit['body'];
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $out[] = $hit;
                if (count($out) >= $limit) {
                    return $out;
                }
            }
        }

        return $out;
    }

    /**
     * @return list<array{heading: string, body: string, source: string, score: float}>
     */
    private static function vectorHits(string $question, int $limit): array
    {
        if (! AiCsEmbedder::supported() || ! self::baseQuery()->whereNotNull('embedding')->exists()) {
            return [];
        }

        $queryVec = AiCsEmbedder::embed([$question]);
        if ($queryVec === null || ! isset($queryVec[0])) {
            return [];
        }

        $scored = [];
        self::baseQuery()
            ->whereNotNull('embedding')
            ->orderBy('id')
            ->chunkById(80, function ($rows) use (&$scored, $queryVec): void {
                foreach ($rows as $chunk) {
                    $embedding = $chunk->embedding;
                    if (! is_array($embedding) || $embedding === []) {
                        continue;
                    }
                    $score = AiCsEmbedder::cosine($queryVec[0], array_map(static fn (mixed $n): float => (float) $n, $embedding));
                    $scored[] = [
                        'heading' => (string) $chunk->heading,
                        'body' => (string) $chunk->body,
                        'source' => (string) $chunk->source_type,
                        'score' => $score,
                    ];
                }
            });

        usort($scored, static fn (array $a, array $b): int => $b['score'] <=> $a['score']);
        $top = array_values(array_filter($scored, static fn (array $row): bool => $row['score'] >= 0.25));

        return array_slice($top, 0, $limit);
    }

    /**
     * @return list<array{heading: string, body: string, source: string, score: float}>
     */
    private static function keywordHits(string $question, int $limit): array
    {
        $tokens = self::tokens($question);
        if ($tokens === []) {
            return [];
        }

        $query = self::baseQuery();
        $query->where(function ($outer) use ($tokens): void {
            foreach ($tokens as $token) {
                $like = '%'.AiCsPlainText::escapeLike($token).'%';
                $outer->orWhereRaw('heading LIKE ? ESCAPE ?', [$like, '\\'])
                    ->orWhereRaw('body LIKE ? ESCAPE ?', [$like, '\\']);
            }
        });

        $rows = $query->orderByDesc('id')->limit(40)->get(['heading', 'body', 'source_type']);
        $scored = [];
        foreach ($rows as $chunk) {
            $hay = mb_strtolower((string) $chunk->heading.' '.$chunk->body);
            $score = 0.0;
            foreach ($tokens as $token) {
                if (str_contains($hay, mb_strtolower($token))) {
                    $score += 1.0;
                }
            }
            if ($score <= 0) {
                continue;
            }
            $scored[] = [
                'heading' => (string) $chunk->heading,
                'body' => (string) $chunk->body,
                'source' => (string) $chunk->source_type,
                'score' => $score,
            ];
        }
        usort($scored, static fn (array $a, array $b): int => $b['score'] <=> $a['score']);

        return array_slice($scored, 0, $limit);
    }

    /** @return Builder<AiCsChunk> */
    private static function baseQuery(): Builder
    {
        $locale = FrontLocale::normalize(app()->getLocale());

        return AiCsChunk::query()
            ->searchable()
            ->where(function ($query) use ($locale): void {
                $query->where('locale', $locale)->orWhereNull('locale');
            })
            ->where(function ($query): void {
                $query->whereNull('document_id')
                    ->orWhereHas('document', function ($document): void {
                        $document->where('is_enabled', true)
                            ->where('status', 'ready')
                            ->where('is_internal', false);
                    });
            });
    }

    /** @return list<string> */
    public static function tokens(string $question): array
    {
        $question = trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $question) ?? $question);
        $parts = preg_split('/\s+/u', $question) ?: [];
        $tokens = [];
        foreach ($parts as $part) {
            $part = trim($part);
            if ($part === '') {
                continue;
            }
            if (preg_match('/\p{Han}/u', $part) === 1 && mb_strlen($part) > 2) {
                $len = mb_strlen($part);
                for ($i = 0; $i < $len - 1; $i++) {
                    $tokens[] = mb_substr($part, $i, 2);
                }
            }
            if (mb_strlen($part) >= 2) {
                $tokens[] = $part;
            }
        }

        $cap = max(12, (int) config('ai-cs.keyword_token_limit', 32));

        return array_values(array_unique(array_slice($tokens, 0, $cap)));
    }
}
