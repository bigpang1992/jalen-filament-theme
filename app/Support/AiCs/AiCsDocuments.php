<?php

declare(strict_types=1);

namespace App\Support\AiCs;

use App\Exceptions\AiCsDocumentException;
use App\Models\AiCs\AiCsChunk;
use App\Models\AiCs\AiCsDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

final class AiCsDocuments
{
    public static function storeUpload(UploadedFile $file, string $title): AiCsDocument
    {
        self::assertUpload($file);
        $disk = (string) config('ai-cs.disk', 'local');
        $dir = trim((string) config('ai-cs.directory', 'ai-cs'), '/');
        $name = bin2hex(random_bytes(16)).'.'.strtolower($file->getClientOriginalExtension());
        $path = $file->storeAs($dir, $name, $disk);
        if (! is_string($path) || $path === '') {
            throw new AiCsDocumentException('store', 500);
        }

        $doc = AiCsDocument::query()->create([
            'title' => mb_substr(trim($title) !== '' ? trim($title) : pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 0, 160),
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 180),
            'stored_path' => $path,
            'mime' => (string) $file->getMimeType(),
            'size' => (int) $file->getSize(),
            'status' => AiCsDocument::STATUS_PENDING,
            'is_enabled' => true,
            'is_internal' => false,
        ]);

        self::parse($doc);

        return $doc->fresh() ?? $doc;
    }

    public static function replaceUpload(AiCsDocument $doc, UploadedFile $file): AiCsDocument
    {
        self::assertUpload($file);
        self::hideChunks($doc);
        $old = $doc->stored_path;
        $disk = (string) config('ai-cs.disk', 'local');
        $dir = trim((string) config('ai-cs.directory', 'ai-cs'), '/');
        $name = bin2hex(random_bytes(16)).'.'.strtolower($file->getClientOriginalExtension());
        $path = $file->storeAs($dir, $name, $disk);
        if (! is_string($path) || $path === '') {
            throw new AiCsDocumentException('store', 500);
        }

        $doc->fill([
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 180),
            'stored_path' => $path,
            'mime' => (string) $file->getMimeType(),
            'size' => (int) $file->getSize(),
            'status' => AiCsDocument::STATUS_PENDING,
            'error_message' => null,
            'parsed_at' => null,
        ])->save();

        if ($old !== '' && $old !== $path) {
            Storage::disk($disk)->delete($old);
        }

        self::parse($doc);

        return $doc->fresh() ?? $doc;
    }

    public static function setEnabled(AiCsDocument $doc, bool $enabled): void
    {
        $doc->is_enabled = $enabled;
        $doc->save();
        self::syncSearchable($doc);
    }

    public static function setInternal(AiCsDocument $doc, bool $internal): void
    {
        $doc->is_internal = $internal;
        $doc->save();
        self::syncSearchable($doc);
    }

    private static function syncSearchable(AiCsDocument $doc): void
    {
        if (! $doc->isSearchable()) {
            self::hideChunks($doc);

            return;
        }
        AiCsChunk::query()->where('document_id', $doc->id)->update(['is_searchable' => true]);
    }

    public static function parse(AiCsDocument $doc): void
    {
        $doc->status = AiCsDocument::STATUS_PROCESSING;
        $doc->error_message = null;
        $doc->save();
        self::hideChunks($doc);

        try {
            $disk = (string) config('ai-cs.disk', 'local');
            $full = Storage::disk($disk)->path($doc->stored_path);
            $kind = AiCsTextExtract::detectKind($full, $doc->original_name);
            $text = AiCsTextExtract::extract($full, $kind);
            $chunks = AiCsChunker::split($text, $doc->title);
            if ($chunks === []) {
                throw new AiCsDocumentException('empty', 422);
            }

            DB::transaction(function () use ($doc, $chunks, $text): void {
                AiCsChunk::query()->where('document_id', $doc->id)->delete();
                $rows = [];
                $now = now();
                foreach ($chunks as $i => $chunk) {
                    $rows[] = [
                        'document_id' => $doc->id,
                        'source_type' => 'document',
                        'source_id' => $doc->id,
                        'source_key' => 'document:'.$doc->id.':'.$i,
                        'heading' => $chunk['heading'] !== '' ? $chunk['heading'] : $doc->title,
                        'body' => $chunk['body'],
                        'locale' => null,
                        'is_searchable' => (bool) $doc->is_enabled && ! (bool) $doc->is_internal,
                        'embedding' => null,
                        'embedding_model' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
                AiCsChunk::query()->insert($rows);
                $doc->fill([
                    'status' => AiCsDocument::STATUS_READY,
                    'error_message' => null,
                    'content_hash' => hash('sha256', $text),
                    'parsed_at' => $now,
                ])->save();
            });

            if ($doc->fresh()?->isSearchable()) {
                AiCsVectorStore::rebuildForDocument((int) $doc->id);
            }
        } catch (\Throwable $e) {
            report($e);
            self::hideChunks($doc);
            $doc->fill([
                'status' => AiCsDocument::STATUS_FAILED,
                'error_message' => mb_substr(self::failLabel($e), 0, 240),
            ])->save();
        }
    }

    public static function hideChunks(AiCsDocument $doc): void
    {
        AiCsChunk::query()->where('document_id', $doc->id)->update([
            'is_searchable' => false,
            'embedding' => null,
        ]);
        AiCsLiveIndex::forget();
    }

    public static function delete(AiCsDocument $doc): void
    {
        $path = $doc->stored_path;
        $doc->delete();
        if ($path !== '') {
            Storage::disk((string) config('ai-cs.disk', 'local'))->delete($path);
        }
    }

    public static function assertUpload(UploadedFile $file): void
    {
        $maxKb = (int) config('ai-cs.max_upload_kb', 5120);
        if (! $file->isValid() || $file->getSize() > $maxKb * 1024) {
            throw new AiCsDocumentException('size', 422);
        }
        $ext = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, AiCsTextExtract::EXTENSIONS, true)) {
            throw new AiCsDocumentException('unsupported', 422);
        }
        $real = $file->getRealPath();
        if (! is_string($real) || $real === '') {
            throw new AiCsDocumentException('unreadable', 422);
        }
        AiCsTextExtract::detectKind($real, $file->getClientOriginalName());
    }

    private static function failLabel(\Throwable $e): string
    {
        return match ($e->getMessage()) {
            'unsupported', 'mime' => '文件类型无法识别',
            'empty' => '未能抽出正文',
            'too_large' => '文件解压后体积过大，已拒绝解析',
            'docx', 'unreadable' => '文件无法读取',
            default => '解析失败，可重试',
        };
    }
}
