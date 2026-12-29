<?php

declare(strict_types=1);

namespace App\Support\AiCs;

final class AiCsChunker
{
    /**
     * @return list<array{heading: string, body: string}>
     */
    public static function split(string $text, ?string $fallbackHeading = null): array
    {
        $text = trim(str_replace(["\r\n", "\r"], "\n", $text));
        if ($text === '') {
            return [];
        }

        $max = max(200, (int) config('ai-cs.chunk_chars', 700));
        $heading = $fallbackHeading ?? '';
        $blocks = preg_split("/\n{2,}/u", $text) ?: [$text];
        $chunks = [];
        $buffer = '';

        foreach ($blocks as $block) {
            $block = trim($block);
            if ($block === '') {
                continue;
            }
            if (preg_match('/^#{1,3}\s+(.+)$/u', $block, $match) === 1) {
                if ($buffer !== '') {
                    $chunks[] = ['heading' => $heading, 'body' => $buffer];
                    $buffer = '';
                }
                $heading = AiCsPlainText::clip(trim($match[1]), 180);

                continue;
            }
            $next = $buffer === '' ? $block : $buffer."\n\n".$block;
            if (mb_strlen($next) <= $max) {
                $buffer = $next;

                continue;
            }
            if ($buffer !== '') {
                $chunks[] = ['heading' => $heading, 'body' => $buffer];
            }
            $buffer = self::sliceLong($block, $heading, $max, $chunks);
        }

        if ($buffer !== '') {
            $chunks[] = ['heading' => $heading, 'body' => $buffer];
        }

        return $chunks;
    }

    /**
     * @param  list<array{heading: string, body: string}>  $chunks
     */
    private static function sliceLong(string $block, string $heading, int $max, array &$chunks): string
    {
        $overlap = max(0, (int) config('ai-cs.chunk_overlap', 80));
        while (mb_strlen($block) > $max) {
            $chunks[] = ['heading' => $heading, 'body' => mb_substr($block, 0, $max)];
            $block = mb_substr($block, max(1, $max - $overlap));
        }

        return $block;
    }
}
