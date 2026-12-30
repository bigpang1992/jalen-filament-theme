<?php

declare(strict_types=1);

namespace App\Support\AiCs;

use App\Exceptions\AiCsDocumentException;
use ZipArchive;

final class AiCsTextExtract
{
    /** @var list<string> */
    public const EXTENSIONS = ['txt', 'md', 'pdf', 'docx'];

    public static function detectKind(string $path, string $originalName): string
    {
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if (! in_array($ext, self::EXTENSIONS, true)) {
            throw new AiCsDocumentException('unsupported', 422);
        }

        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new AiCsDocumentException('unreadable', 422);
        }
        $head = (string) fread($handle, 8);
        fclose($handle);

        return match ($ext) {
            'pdf' => str_starts_with($head, '%PDF') ? 'pdf' : throw new AiCsDocumentException('mime', 422),
            'docx' => str_starts_with($head, 'PK') ? 'docx' : throw new AiCsDocumentException('mime', 422),
            default => self::looksBinary($path) ? throw new AiCsDocumentException('mime', 422) : $ext,
        };
    }

    public static function extract(string $path, string $kind): string
    {
        $text = match ($kind) {
            'txt', 'md' => self::fromPlain($path),
            'docx' => self::fromDocx($path),
            'pdf' => self::fromPdf($path),
            default => throw new AiCsDocumentException('unsupported', 422),
        };

        $text = trim($text);
        if ($text === '') {
            throw new AiCsDocumentException('empty', 422);
        }

        return $text;
    }

    private static function looksBinary(string $path): bool
    {
        $sample = (string) file_get_contents($path, false, null, 0, 800);
        if ($sample === '') {
            return true;
        }

        return str_contains($sample, "\0") || ! mb_check_encoding($sample, 'UTF-8');
    }

    private static function fromPlain(string $path): string
    {
        $raw = (string) file_get_contents($path);
        if (! mb_check_encoding($raw, 'UTF-8')) {
            $converted = mb_convert_encoding($raw, 'UTF-8', 'UTF-8,GBK,GB2312,ISO-8859-1');
            $raw = is_string($converted) ? $converted : $raw;
        }

        return $raw;
    }

    private static function fromDocx(string $path): string
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new AiCsDocumentException('docx', 422);
        }
        $stat = $zip->statName('word/document.xml');
        $limit = self::extractLimit();
        if (is_array($stat) && (int) $stat['size'] > $limit) {
            $zip->close();
            throw new AiCsDocumentException('too_large', 422);
        }
        $xml = $zip->getFromName('word/document.xml', $limit + 1);
        $zip->close();
        if (! is_string($xml) || $xml === '') {
            throw new AiCsDocumentException('docx', 422);
        }
        if (strlen($xml) > $limit) {
            throw new AiCsDocumentException('too_large', 422);
        }
        $xml = str_replace(['</w:p>', '</w:tr>', '<w:tab/>'], ["\n", "\n", "\t"], $xml);

        return AiCsPlainText::fromHtml($xml);
    }

    private static function fromPdf(string $path): string
    {
        $binary = (string) file_get_contents($path);
        $parts = [];
        $remaining = self::extractLimit();
        if (preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $binary, $streams) > 0) {
            foreach ($streams[1] as $stream) {
                $decoded = self::inflate($stream, $remaining);
                if ($decoded !== '') {
                    $remaining -= strlen($decoded);
                    if ($remaining < 0) {
                        throw new AiCsDocumentException('too_large', 422);
                    }
                }
                $parts[] = self::pdfStrings($decoded !== '' ? $decoded : $stream);
            }
        }
        $parts[] = self::pdfStrings($binary);
        $text = trim(implode("\n", array_filter($parts)));

        return AiCsPlainText::fromHtml($text);
    }

    private static function inflate(string $stream, int $limit): string
    {
        $encodings = [
            [$stream, ZLIB_ENCODING_DEFLATE],
            [$stream, ZLIB_ENCODING_RAW],
        ];
        if (strlen($stream) > 2) {
            $encodings[] = [substr($stream, 2), ZLIB_ENCODING_RAW];
        }

        foreach ($encodings as [$data, $encoding]) {
            $result = self::inflateBounded($data, $encoding, $limit);
            if ($result !== null) {
                return $result;
            }
        }

        return '';
    }

    private static function inflateBounded(string $data, int $encoding, int $limit): ?string
    {
        $ctx = @inflate_init($encoding);
        if ($ctx === false) {
            return null;
        }

        $out = '';
        $chunkSize = 8192;
        $len = strlen($data);
        for ($offset = 0; $offset < $len; $offset += $chunkSize) {
            $chunk = @inflate_add($ctx, substr($data, $offset, $chunkSize), ZLIB_NO_FLUSH);
            if ($chunk === false) {
                return null;
            }
            $out .= $chunk;
            if (strlen($out) > $limit) {
                throw new AiCsDocumentException('too_large', 422);
            }
        }

        $tail = @inflate_add($ctx, '', ZLIB_FINISH);
        if ($tail === false) {
            return null;
        }
        $out .= $tail;
        if (strlen($out) > $limit) {
            throw new AiCsDocumentException('too_large', 422);
        }

        return $out;
    }

    private static function extractLimit(): int
    {
        return max(65536, (int) config('ai-cs.max_extract_bytes', 20971520));
    }

    private static function pdfStrings(string $content): string
    {
        $out = [];
        if (preg_match_all('/\((?:\\\\.|[^\\\\)])*\)\s*Tj/s', $content, $matches) > 0) {
            foreach ($matches[0] as $item) {
                $out[] = self::decodePdfToken((string) preg_replace('/\)\s*Tj$/', '', substr($item, 1)));
            }
        }
        if (preg_match_all('/\[(.*?)\]\s*TJ/s', $content, $arrays) > 0) {
            foreach ($arrays[1] as $array) {
                if (preg_match_all('/\((?:\\\\.|[^\\\\)])*\)/s', $array, $bits) > 0) {
                    foreach ($bits[0] as $bit) {
                        $out[] = self::decodePdfToken(substr($bit, 1, -1));
                    }
                }
                if (preg_match_all('/<([0-9A-Fa-f\s]+)>/s', $array, $hexes) > 0) {
                    foreach ($hexes[1] as $hex) {
                        $out[] = self::decodePdfHex($hex);
                    }
                }
            }
        }
        if (preg_match_all('/<([0-9A-Fa-f\s]+)>\s*Tj/s', $content, $hexTj) > 0) {
            foreach ($hexTj[1] as $hex) {
                $out[] = self::decodePdfHex($hex);
            }
        }

        return implode(' ', array_filter($out, static fn (string $bit): bool => trim($bit) !== ''));
    }

    private static function decodePdfToken(string $value): string
    {
        $value = str_replace(['\\n', '\\r', '\\t', '\\(', '\\)', '\\\\'], ["\n", "\r", "\t", '(', ')', '\\'], $value);
        if (str_starts_with($value, "\xFE\xFF")) {
            $converted = mb_convert_encoding(substr($value, 2), 'UTF-8', 'UTF-16BE');

            return $converted !== '' ? $converted : $value;
        }

        return $value;
    }

    private static function decodePdfHex(string $hex): string
    {
        $hex = preg_replace('/\s+/', '', $hex) ?? $hex;
        if ($hex === '' || strlen($hex) % 2 === 1) {
            return '';
        }
        $binary = hex2bin($hex);
        if (! is_string($binary) || $binary === '') {
            return '';
        }
        if (str_starts_with($binary, "\xFE\xFF")) {
            return mb_convert_encoding(substr($binary, 2), 'UTF-8', 'UTF-16BE');
        }
        if (mb_check_encoding($binary, 'UTF-8')) {
            return $binary;
        }

        return '';
    }
}
