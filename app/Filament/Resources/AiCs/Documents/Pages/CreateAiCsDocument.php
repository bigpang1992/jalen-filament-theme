<?php

declare(strict_types=1);

namespace App\Filament\Resources\AiCs\Documents\Pages;

use App\Filament\Resources\AiCs\Documents\AiCsDocumentResource;
use App\Models\AiCs\AiCsDocument;
use App\Support\AiCs\AiCsDocuments;
use App\Support\AiCs\AiCsTextExtract;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class CreateAiCsDocument extends CreateRecord
{
    protected static string $resource = AiCsDocumentResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $path = is_array($data['upload'] ?? null) ? (string) (($data['upload'][0] ?? '')) : (string) ($data['upload'] ?? '');
        $disk = (string) config('ai-cs.disk', 'local');
        if ($path === '' || ! Storage::disk($disk)->exists($path)) {
            throw ValidationException::withMessages(['upload' => __('admin.ai_cs.upload_invalid')]);
        }

        $full = Storage::disk($disk)->path($path);
        $named = $data['original_upload_name'] ?? null;
        $original = is_array($named) ? (string) (($named[0] ?? '') ?: basename($path)) : (string) ($named ?: basename($path));
        try {
            AiCsTextExtract::detectKind($full, $original);
        } catch (\Throwable) {
            Storage::disk($disk)->delete($path);
            throw ValidationException::withMessages(['upload' => __('admin.ai_cs.upload_invalid')]);
        }

        $doc = AiCsDocument::query()->create([
            'title' => mb_substr(trim((string) ($data['title'] ?? $original)), 0, 160),
            'original_name' => $original,
            'stored_path' => $path,
            'mime' => Storage::disk($disk)->mimeType($path) ?: null,
            'size' => (int) Storage::disk($disk)->size($path),
            'status' => AiCsDocument::STATUS_PENDING,
            'is_enabled' => true,
            'is_internal' => (bool) ($data['is_internal'] ?? false),
        ]);
        AiCsDocuments::parse($doc);

        return $doc;
    }
}
