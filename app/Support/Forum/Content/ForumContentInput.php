<?php

declare(strict_types=1);

namespace App\Support\Forum\Content;

use App\Enums\Forum\ForumAttachmentType;
use App\Support\Forum\ForumSettings;
use Illuminate\Http\Request;

final class ForumContentInput
{
    public const EXP_MAX = 100000000;

    /** @return array<string, list<string>> */
    public static function rules(): array
    {
        return [
            'tags' => ['nullable', 'string', 'max:800'],
            'read_exp' => ['nullable', 'integer', 'min:0', 'max:'.self::EXP_MAX],
            'attachments' => ['nullable', 'array', 'max:'.max(1, ForumSettings::int('attachment_max_files'))],
            'attachments.*' => ['file', 'extensions:'.implode(',', ForumAttachmentType::extensions()), 'max:'.ForumSettings::int('attachment_max_kb')],
            'attachment_cost' => ['nullable', 'integer', 'min:0', 'max:'.ForumSettings::int('attachment_max_cost')],
            'attachment_min_exp' => ['nullable', 'integer', 'min:0', 'max:'.self::EXP_MAX],
            'remove_attachments' => ['nullable', 'array', 'max:20'],
            'remove_attachments.*' => ['integer', 'min:1'],
            'draft_id' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function extras(Request $request, array $data): array
    {
        $files = $request->file('attachments', []);
        $files = is_array($files) ? array_values($files) : [];

        return [
            'tags' => $request->has('tags') ? ForumTags::parse((string) ($data['tags'] ?? '')) : null,
            'readExp' => $request->has('read_exp') ? (int) ($data['read_exp'] ?? 0) : null,
            'attachments' => $files,
            'attachmentCost' => (int) ($data['attachment_cost'] ?? 0),
            'attachmentMinExp' => (int) ($data['attachment_min_exp'] ?? 0),
            'removeAttachments' => array_values(array_unique(array_map('intval', (array) ($data['remove_attachments'] ?? [])))),
            'draftId' => isset($data['draft_id']) ? (int) $data['draft_id'] : null,
        ];
    }
}
