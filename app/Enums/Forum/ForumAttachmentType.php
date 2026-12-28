<?php

declare(strict_types=1);

namespace App\Enums\Forum;

/** 允许上传的附件扩展名及对应可接受的实际 MIME。 */
enum ForumAttachmentType: string
{
    case Pdf = 'pdf';
    case Txt = 'txt';
    case Md = 'md';
    case Csv = 'csv';
    case Zip = 'zip';
    case SevenZip = '7z';
    case Rar = 'rar';
    case Docx = 'docx';
    case Xlsx = 'xlsx';
    case Pptx = 'pptx';
    case Jpg = 'jpg';
    case Jpeg = 'jpeg';
    case Png = 'png';
    case Webp = 'webp';
    case Gif = 'gif';

    /** @return list<string> */
    public static function extensions(): array
    {
        return array_map(static fn (self $type): string => $type->value, self::cases());
    }

    public static function accept(): string
    {
        return implode(',', array_map(static fn (string $ext): string => '.'.$ext, self::extensions()));
    }

    public function allows(string $mime): bool
    {
        return in_array(strtolower($mime), $this->mimes(), true);
    }

    public function isText(): bool
    {
        return in_array($this, [self::Txt, self::Md, self::Csv], true);
    }

    /** @return list<string> */
    private function mimes(): array
    {
        return match ($this) {
            self::Pdf => ['application/pdf'],
            self::Txt, self::Md => ['text/plain'],
            self::Csv => ['text/plain', 'text/csv', 'application/csv'],
            self::Zip => ['application/zip', 'application/x-zip-compressed'],
            self::SevenZip => ['application/x-7z-compressed'],
            self::Rar => ['application/vnd.rar', 'application/x-rar', 'application/x-rar-compressed'],
            self::Docx => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
            self::Xlsx => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'],
            self::Pptx => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip'],
            self::Jpg, self::Jpeg => ['image/jpeg'],
            self::Png => ['image/png'],
            self::Webp => ['image/webp'],
            self::Gif => ['image/gif'],
        };
    }
}
