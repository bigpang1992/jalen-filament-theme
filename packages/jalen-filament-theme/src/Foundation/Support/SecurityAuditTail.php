<?php

namespace Jalen\FilamentTheme\Foundation\Support;

/**
 * 读取 security 日志文件尾部，供安全概览页展示。不接受外部路径。
 */
final class SecurityAuditTail
{
    /**
     * @return list<string>
     */
    public static function lines(int $limit = 30): array
    {
        $limit = max(1, min($limit, 200));
        $path = self::latestLogPath();

        if ($path === null) {
            return [];
        }

        $size = filesize($path);

        if ($size === false || $size === 0) {
            return [];
        }

        $handle = fopen($path, 'rb');

        if ($handle === false) {
            return [];
        }

        $chunkSize = (int) min($size, 65536);
        fseek($handle, -$chunkSize, SEEK_END);
        $chunk = fread($handle, $chunkSize);
        fclose($handle);

        if (! is_string($chunk) || $chunk === '') {
            return [];
        }

        if ($chunkSize < $size) {
            $break = strpos($chunk, "\n");

            if ($break !== false) {
                $chunk = substr($chunk, $break + 1);
            }
        }

        $lines = preg_split("/\r\n|\n|\r/", trim($chunk)) ?: [];
        $lines = array_values(array_filter(
            $lines,
            static fn (string $line): bool => $line !== '',
        ));

        return array_map(
            static fn (string $line): string => mb_substr($line, 0, 500),
            array_slice($lines, -$limit),
        );
    }

    private static function latestLogPath(): ?string
    {
        $directory = storage_path('logs');
        $files = glob($directory.DIRECTORY_SEPARATOR.'security*.log') ?: [];

        if ($files === []) {
            return null;
        }

        usort($files, static function (string $left, string $right): int {
            return filemtime($right) <=> filemtime($left);
        });

        return $files[0];
    }
}
