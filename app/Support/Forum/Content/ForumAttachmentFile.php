<?php

declare(strict_types=1);

namespace App\Support\Forum\Content;

use App\Enums\Forum\ForumAttachmentType;
use App\Support\Forum\ForumAccess;
use App\Support\Forum\ForumSettings;
use finfo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

final readonly class ForumAttachmentFile
{
    public const DISK = 'local';

    private const NAME_MAX = 120;

    private function __construct(
        public string $name,
        public string $mime,
        public int $size,
        public string $source,
    ) {}

    public static function inspect(UploadedFile $file): self
    {
        $source = $file->getRealPath();
        if (! $file->isValid() || ! is_string($source) || ! is_file($source)) {
            ForumAccess::fail('forum_content.error_attachment_invalid');
        }
        $original = $file->getClientOriginalName();
        $dot = strrpos($original, '.');
        $type = $dot === false ? null : ForumAttachmentType::tryFrom(strtolower(substr($original, $dot + 1)));
        if ($type === null) {
            ForumAccess::fail('forum_content.error_attachment_type');
        }
        $size = (int) filesize($source);
        $maxKb = ForumSettings::int('attachment_max_kb');
        if ($size <= 0 || $size > $maxKb * 1024) {
            ForumAccess::fail('forum_content.error_attachment_size', ['n' => $maxKb]);
        }
        $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($source);
        if (! $type->allows($mime) || ($type->isText() && self::looksExecutable($source))) {
            ForumAccess::fail('forum_content.error_attachment_type');
        }

        return new self(self::cleanName($original, $type), $mime, $size, $source);
    }

    public static function cleanName(string $original, ForumAttachmentType $type): string
    {
        $parts = explode('/', str_replace('\\', '/', $original));
        $base = (string) end($parts);
        $dot = strrpos($base, '.');
        $stem = $dot === false ? $base : substr($base, 0, $dot);
        $stem = (string) preg_replace('/[^\p{L}\p{N} ._()-]+/u', '_', $stem);
        $stem = trim((string) preg_replace('/\s+/u', ' ', $stem), ' ._');
        $stem = mb_substr($stem, 0, self::NAME_MAX);

        return ($stem !== '' ? $stem : 'attachment').'.'.$type->value;
    }

    public static function randomPath(): string
    {
        $token = Str::lower(Str::random(32));

        return 'forum-attachments/'.substr($token, 0, 2).'/'.$token.'.bin';
    }

    public static function isStoredPath(string $path): bool
    {
        return preg_match('#^forum-attachments/[a-z0-9]{2}/[a-z0-9]{32}\.bin$#', $path) === 1;
    }

    private static function looksExecutable(string $source): bool
    {
        $head = (string) file_get_contents($source, false, null, 0, 4096);

        return preg_match('/<\?php|<script\b|<!doctype html|<html\b/i', $head) === 1;
    }
}
