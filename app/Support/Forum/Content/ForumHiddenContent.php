<?php

declare(strict_types=1);

namespace App\Support\Forum\Content;

/** [hide]...[/hide] 语法解析。未闭合的块一直隐藏到正文结尾。 */
final class ForumHiddenContent
{
    private const TAG = '#\[(/?)hide\]#i';

    public static function has(?string $markdown): bool
    {
        return stripos((string) $markdown, '[hide]') !== false;
    }

    /**
     * @return list<array{start: int, end: int, inner: string}> 字节偏移，start 为开标签起点，end 为闭标签终点
     */
    public static function blocks(string $markdown): array
    {
        if (! self::has($markdown)) {
            return [];
        }
        preg_match_all(self::TAG, $markdown, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

        $blocks = [];
        $depth = 0;
        $start = 0;
        $innerStart = 0;
        foreach ($matches as $match) {
            [$tag, $offset] = $match[0];
            $closing = $match[1][0] === '/';
            if (! $closing) {
                if ($depth === 0) {
                    $start = $offset;
                    $innerStart = $offset + strlen($tag);
                }
                $depth++;

                continue;
            }
            if ($depth === 0) {
                continue;
            }
            $depth--;
            if ($depth === 0) {
                $blocks[] = [
                    'start' => $start,
                    'end' => $offset + strlen($tag),
                    'inner' => substr($markdown, $innerStart, $offset - $innerStart),
                ];
            }
        }
        if ($depth > 0) {
            $blocks[] = ['start' => $start, 'end' => strlen($markdown), 'inner' => substr($markdown, $innerStart)];
        }

        return $blocks;
    }

    public static function strip(?string $markdown, string $replacement = "\n\n"): string
    {
        $markdown = (string) $markdown;
        $blocks = self::blocks($markdown);
        if ($blocks === []) {
            return $markdown;
        }

        $out = '';
        $cursor = 0;
        foreach ($blocks as $block) {
            $out .= substr($markdown, $cursor, $block['start'] - $cursor).$replacement;
            $cursor = $block['end'];
        }

        return $out.substr($markdown, $cursor);
    }

    public static function reveal(string $markdown): string
    {
        $blocks = self::blocks($markdown);
        if ($blocks === []) {
            return $markdown;
        }

        $out = '';
        $cursor = 0;
        foreach ($blocks as $block) {
            $inner = (string) preg_replace(self::TAG, '', $block['inner']);
            $out .= substr($markdown, $cursor, $block['start'] - $cursor).$inner;
            $cursor = $block['end'];
        }

        return $out.substr($markdown, $cursor);
    }

    /** @param  list<array{start: int, end: int, inner: string}>  $blocks */
    public static function overlaps(array $blocks, int $start, int $end): bool
    {
        foreach ($blocks as $block) {
            if ($start < $block['end'] && $end > $block['start']) {
                return true;
            }
        }

        return false;
    }
}
