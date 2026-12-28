<?php

declare(strict_types=1);

namespace App\Support\Forum;

use App\Support\Forum\Content\ForumHiddenContent;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Str;
use Jalen\FilamentTheme\Support\HtmlSanitizer;

/** 论坛正文以 Markdown 原文存储，渲染时禁用原始 HTML，图片只允许本站地址。 */
final class ForumContent
{
    private const ALLOWED_TAGS = [
        'p', 'br', 'strong', 'em', 'b', 'i', 's', 'ul', 'ol', 'li',
        'h2', 'h3', 'h4', 'h5', 'h6', 'blockquote', 'a', 'img', 'hr',
    ];

    private const ALLOWED_ATTRIBUTES = [
        'a' => ['href', 'title', 'target', 'rel'],
        'img' => ['src', 'alt', 'title', 'loading'],
    ];

    private const IMAGE_PREFIXES = ['/storage/', '/images/'];

    /** 默认剔除 [hide] 隐藏内容，任何直接调用都不会泄露。 */
    public static function render(?string $markdown): string
    {
        return self::renderRaw(ForumHiddenContent::strip($markdown));
    }

    /** 输出包含隐藏内容的完整正文，调用方必须先完成鉴权。 */
    public static function renderRevealed(?string $markdown): string
    {
        return self::renderRaw(ForumHiddenContent::reveal((string) $markdown));
    }

    private static function renderRaw(string $markdown): string
    {
        $markdown = trim($markdown);
        if ($markdown === '') {
            return '';
        }

        $html = Str::markdown($markdown, [
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
            'renderer' => ['soft_break' => "<br>\n"],
            'max_nesting_level' => 20,
        ]);
        $html = preg_replace('#<(/?)h1>#', '<$1h2>', $html) ?? $html;
        $html = preg_replace('#<pre><code[^>]*>(.*?)</code></pre>#s', '<blockquote><p>$1</p></blockquote>', $html) ?? $html;

        return self::tighten(HtmlSanitizer::clean($html));
    }

    /** @return list<string> 正文渲染后实际输出的图片地址，包含隐藏块内的图片 */
    public static function images(?string $markdown): array
    {
        if (! str_contains((string) $markdown, '![')) {
            return [];
        }

        return self::extractImages(self::renderRevealed($markdown));
    }

    /** @return list<string> 只在隐藏块内出现的图片地址 */
    public static function hiddenImages(?string $markdown): array
    {
        if (! ForumHiddenContent::has($markdown) || ! str_contains((string) $markdown, '![')) {
            return [];
        }

        return array_values(array_diff(self::images($markdown), self::visibleImages($markdown)));
    }

    /** @return list<string> */
    public static function visibleImages(?string $markdown): array
    {
        if (! str_contains((string) $markdown, '![')) {
            return [];
        }

        return self::extractImages(self::render($markdown));
    }

    public static function isPublicImage(string $src): bool
    {
        foreach (self::IMAGE_PREFIXES as $prefix) {
            if (str_starts_with($src, $prefix)) {
                return true;
            }
        }

        return false;
    }

    /** @return list<string> */
    private static function extractImages(string $html): array
    {
        preg_match_all('#<img\b[^>]*\ssrc="([^"]+)"#i', $html, $matches);

        return array_values(array_unique($matches[1]));
    }

    public static function plain(?string $markdown, int $limit = 120): string
    {
        $text = ForumHiddenContent::strip($markdown, ' ');
        $text = preg_replace('/!\[[^\]]*\]\([^)]*\)/u', ' ', $text) ?? $text;
        $text = preg_replace('/\[([^\]]*)\]\([^)]*\)/u', '$1', $text) ?? $text;
        $text = preg_replace('/[#>*_`~]+/u', ' ', $text) ?? $text;
        $text = trim(preg_replace('/\s+/u', ' ', strip_tags($text)) ?? '');

        return Str::limit($text, $limit);
    }

    public static function localImage(?string $src): ?string
    {
        $src = trim((string) $src);
        if ($src === '' || str_contains($src, '\\') || str_contains($src, '..')) {
            return null;
        }

        if (preg_match('#^https?://#i', $src) === 1) {
            $host = strtolower((string) parse_url($src, PHP_URL_HOST));
            $hosts = array_filter([
                strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST)),
                strtolower(request()->getHost()),
            ]);
            if (! in_array($host, $hosts, true)) {
                return null;
            }
            $src = (string) parse_url($src, PHP_URL_PATH);
        }

        if (str_starts_with($src, ForumImages::URL_PREFIX)) {
            return ForumImages::tokenFrom($src) !== null ? $src : null;
        }

        foreach (self::IMAGE_PREFIXES as $prefix) {
            if (str_starts_with($src, $prefix) && preg_match('#^/[A-Za-z0-9_./-]+\.(jpe?g|png|webp|gif)$#i', $src) === 1) {
                return $src;
            }
        }

        return null;
    }

    private static function tighten(string $html): string
    {
        if ($html === '') {
            return '';
        }

        $document = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8"><div id="__forum_root__">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new DOMXPath($document);
        $root = $xpath->query('//div[@id="__forum_root__"]')->item(0);
        if (! $root instanceof DOMElement) {
            return '';
        }

        $elements = iterator_to_array($xpath->query('.//*', $root));
        foreach ($elements as $element) {
            self::tightenElement($element);
        }

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $document->saveHTML($child);
        }

        return $out;
    }

    private static function tightenElement(DOMElement $element): void
    {
        $tag = strtolower($element->nodeName);
        $parent = $element->parentNode;
        if (! $parent) {
            return;
        }
        if (! in_array($tag, self::ALLOWED_TAGS, true)) {
            while ($element->firstChild) {
                $parent->insertBefore($element->firstChild, $element);
            }
            $parent->removeChild($element);

            return;
        }

        $allowed = self::ALLOWED_ATTRIBUTES[$tag] ?? [];
        foreach (iterator_to_array($element->attributes) as $attribute) {
            if (! in_array(strtolower($attribute->nodeName), $allowed, true)) {
                $element->removeAttribute($attribute->nodeName);
            }
        }

        if ($tag === 'img') {
            $src = self::localImage($element->getAttribute('src'));
            if ($src === null) {
                $parent->removeChild($element);

                return;
            }
            $element->setAttribute('src', $src);
            $element->setAttribute('loading', 'lazy');
        }

        if ($tag === 'a') {
            $href = $element->getAttribute('href');
            if (preg_match('#^(https?://|/(?!/)|\#)#i', $href) !== 1) {
                $element->removeAttribute('href');
            }
            $element->setAttribute('rel', 'nofollow ugc noopener noreferrer');
        }
    }
}
