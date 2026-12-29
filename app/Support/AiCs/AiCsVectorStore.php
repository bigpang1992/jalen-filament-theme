<?php

declare(strict_types=1);

namespace App\Support\AiCs;

use App\Models\AiCs\AiCsChunk;

final class AiCsVectorStore
{
    public static function rebuildForDocument(int $documentId): void
    {
        $chunks = AiCsChunk::query()
            ->where('document_id', $documentId)
            ->where('is_searchable', true)
            ->orderBy('id')
            ->get(['id', 'heading', 'body']);

        self::fill($chunks->all());
    }

    public static function rebuildSearchable(): void
    {
        AiCsChunk::query()
            ->searchable()
            ->orderBy('id')
            ->chunkById(40, function ($rows): void {
                self::fill($rows->all());
            });
    }

    public static function fillMissing(): void
    {
        if (! AiCsEmbedder::supported()) {
            return;
        }

        AiCsChunk::query()
            ->searchable()
            ->whereNull('embedding')
            ->orderBy('id')
            ->chunkById(40, function ($rows): void {
                self::fill($rows->all());
            });
    }

    /**
     * @param  list<AiCsChunk>|iterable<int, AiCsChunk>  $chunks
     */
    private static function fill(iterable $chunks): void
    {
        if (! AiCsEmbedder::supported()) {
            return;
        }

        $batch = [];
        foreach ($chunks as $chunk) {
            $batch[] = $chunk;
            if (count($batch) >= (int) config('ai-cs.embed_batch', 16)) {
                self::embedBatch($batch);
                $batch = [];
            }
        }
        if ($batch !== []) {
            self::embedBatch($batch);
        }
    }

    /** @param  list<AiCsChunk>  $batch */
    private static function embedBatch(array $batch): void
    {
        $texts = [];
        foreach ($batch as $chunk) {
            $texts[] = trim(($chunk->heading ? $chunk->heading.'。' : '').$chunk->body);
        }
        $vectors = AiCsEmbedder::embed($texts);
        if ($vectors === null) {
            return;
        }
        $model = AiCsEmbedder::modelName();
        foreach ($batch as $i => $chunk) {
            $chunk->forceFill([
                'embedding' => $vectors[$i] ?? null,
                'embedding_model' => $model,
            ])->save();
        }
    }
}
