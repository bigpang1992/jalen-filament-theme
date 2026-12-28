<?php

declare(strict_types=1);

namespace App\Support\Forum\Content;

use App\Support\Forum\ForumContent;
use League\CommonMark\GithubFlavoredMarkdownConverter;
use League\CommonMark\Parser\MarkdownParser;
use League\CommonMark\Reference\ReferenceMapInterface;
use League\CommonMark\Util\RegexHelper;
use League\CommonMark\Util\UrlEncoder;

/** 在 Markdown 原文中定位图片写法（内联、引用式、折叠式、简写式）。 */
final class ForumMarkdownImages
{
    private const TITLE = '(?:"(?:\\\\.|[^"\\\\])*"|\'(?:\\\\.|[^\'\\\\])*\'|\((?:\\\\.|[^()\\\\])*\))';

    private const LABEL = '(?:\\\\.|[^\[\]\\\\]){0,999}';

    private const SPACE = '[ \t]*(?:\r?\n[ \t>]*)?';

    /**
     * @return list<array{start: int, end: int, alt: string, src: string, title: string}>
     */
    public static function scan(string $markdown): array
    {
        if (! str_contains($markdown, '![')) {
            return [];
        }

        $references = self::references($markdown);
        $found = [];
        $offset = 0;
        while (($start = strpos($markdown, '![', $offset)) !== false) {
            $offset = $start + 2;
            if (self::isEscaped($markdown, $start)) {
                continue;
            }
            $close = self::closingBracket($markdown, $start + 2);
            if ($close === null) {
                continue;
            }
            $alt = substr($markdown, $start + 2, $close - $start - 2);
            $image = self::inline($markdown, $close + 1) ?? self::reference($markdown, $close + 1, $alt, $references);
            if ($image === null) {
                continue;
            }
            $src = ForumContent::localImage($image['url']);
            if ($src === null) {
                continue;
            }
            $found[] = ['start' => $start, 'end' => $image['end'], 'alt' => $alt, 'src' => $src, 'title' => $image['title']];
            $offset = $image['end'];
        }

        return $found;
    }

    /** @param  array{start: int, end: int, alt: string, src: string, title: string}  $image */
    public static function build(array $image, string $src): string
    {
        $alt = str_replace(["\r", "\n"], ' ', $image['alt']);
        $title = $image['title'] !== '' ? ' "'.addcslashes($image['title'], '"\\').'"' : '';

        return '!['.$alt.']('.$src.$title.')';
    }

    /**
     * @param  list<array{start: int, end: int, alt: string, src: string, title: string}>  $images
     * @param  callable(array{start: int, end: int, alt: string, src: string, title: string}): string  $replace
     */
    public static function rewrite(string $markdown, array $images, callable $replace): string
    {
        $out = '';
        $cursor = 0;
        foreach ($images as $image) {
            $out .= substr($markdown, $cursor, $image['start'] - $cursor).$replace($image);
            $cursor = $image['end'];
        }

        return $out.substr($markdown, $cursor);
    }

    /** 把文档里的引用定义重新序列化，便于单独渲染某个片段。 */
    public static function definitions(string $markdown): string
    {
        $lines = [];
        foreach (self::references($markdown) as $reference) {
            $lines[] = '['.$reference->getLabel().']: <'.$reference->getDestination().'>';
        }

        return implode("\n", $lines);
    }

    /** @return array{url: string, title: string, end: int}|null */
    private static function inline(string $markdown, int $at): ?array
    {
        if (($markdown[$at] ?? '') !== '(') {
            return null;
        }
        $pattern = '~\G\('.self::SPACE.'(<[^<>\r\n]*>|(?:\\\\.|[^\s()<>\\\\]|\((?:[^\s()<>])*\))+)'
            .'(?:(?:[ \t]+|[ \t]*\r?\n[ \t>]*)('.self::TITLE.'))?'.self::SPACE.'\)~';
        if (preg_match($pattern, $markdown, $match, 0, $at) !== 1) {
            return null;
        }
        $raw = $match[1];
        if (str_starts_with($raw, '<')) {
            $raw = substr($raw, 1, -1);
        }
        $title = isset($match[2]) ? RegexHelper::unescape(substr($match[2], 1, -1)) : '';

        return [
            'url' => UrlEncoder::unescapeAndEncode(RegexHelper::unescape($raw)),
            'title' => $title,
            'end' => $at + strlen($match[0]),
        ];
    }

    /** @return array{url: string, title: string, end: int}|null */
    private static function reference(string $markdown, int $at, string $alt, ReferenceMapInterface $references): ?array
    {
        $label = $alt;
        $end = $at;
        if (($markdown[$at] ?? '') === '[' && preg_match('~\G\[('.self::LABEL.')\]~s', $markdown, $match, 0, $at) === 1) {
            $label = $match[1] !== '' ? $match[1] : $alt;
            $end = $at + strlen($match[0]);
        }
        $label = (string) preg_replace('~\r?\n[ \t>]*~', ' ', $label);
        if (trim($label) === '') {
            return null;
        }
        $reference = $references->get($label);
        if ($reference === null) {
            return null;
        }

        return ['url' => $reference->getDestination(), 'title' => $reference->getTitle(), 'end' => $end];
    }

    private static function references(string $markdown): ReferenceMapInterface
    {
        $converter = new GithubFlavoredMarkdownConverter(['html_input' => 'escape', 'allow_unsafe_links' => false, 'max_nesting_level' => 20]);

        return (new MarkdownParser($converter->getEnvironment()))->parse($markdown)->getReferenceMap();
    }

    private static function closingBracket(string $markdown, int $from): ?int
    {
        $depth = 0;
        $length = strlen($markdown);
        for ($i = $from; $i < $length; $i++) {
            $char = $markdown[$i];
            if ($char === '\\') {
                $i++;

                continue;
            }
            if ($char === '[') {
                $depth++;
            } elseif ($char === ']') {
                if ($depth === 0) {
                    return $i;
                }
                $depth--;
            } elseif ($char === "\n" && preg_match('~\G\n[ \t>]*\r?\n~', $markdown, $unused, 0, $i) === 1) {
                return null;
            }
        }

        return null;
    }

    private static function isEscaped(string $markdown, int $at): bool
    {
        $slashes = 0;
        while ($at - $slashes > 0 && $markdown[$at - $slashes - 1] === '\\') {
            $slashes++;
        }

        return $slashes % 2 === 1;
    }
}
