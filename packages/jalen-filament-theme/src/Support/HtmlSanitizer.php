<?php

namespace Jalen\FilamentTheme\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;

/**
 * 富文本白名单净化（防存储型 XSS）。
 *
 * 使用场景：后台富文本编辑器（FAQ content）与任何「后台维护但前端直出」的 HTML。
 * 设计取舍：
 * - 用 DOM 解析而非正则替换（正则处理 HTML 不可靠，易被畸形标签绕过）；
 * - 只保留白名单标签与属性，其余标签解包（保留文本）或整体丢弃；
 * - 剥离所有 on* 事件属性、javascript:/data: 等危险协议；
 * - style 仅保留白名单 CSS 属性，拒绝 url()/expression 等；
 * - 外链统一加 rel="noopener noreferrer nofollow"：防 tabnabbing，且不向第三方传递权重。
 */
class HtmlSanitizer
{
    /** 危险协议（大小写与空白混写都会被识别）。 */
    private const DANGEROUS_SCHEMES = ['javascript', 'vbscript', 'data', 'file', 'blob'];

    /**
     * 净化 HTML 片段。
     */
    public static function clean(?string $html): string
    {
        $html = trim((string) $html);

        if ($html === '') {
            return '';
        }

        $html = RichEditorVideos::expandCustomBlocks($html);

        $allowedTags = (array) config('security.html.allowed_tags', []);
        $allowedAttributes = (array) config('security.html.allowed_attributes', []);
        $allowedSchemes = (array) config('security.html.allowed_schemes', ['http', 'https']);
        $allowedStyles = (array) config('security.html.allowed_styles', []);

        $document = new DOMDocument('1.0', 'UTF-8');

        // 用 div 包裹并声明 UTF-8，避免中文乱码与片段被截断
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML(
            '<?xml encoding="UTF-8"><div id="__sanitize_root__">'.$html.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new DOMXPath($document);
        $root = $xpath->query('//div[@id="__sanitize_root__"]')->item(0);

        if (! $root instanceof DOMElement) {
            return '';
        }

        self::walk($root, $allowedTags, $allowedAttributes, $allowedSchemes, $allowedStyles);

        $output = '';

        foreach ($root->childNodes as $child) {
            $output .= $document->saveHTML($child);
        }

        return $output;
    }

    /**
     * 递归处理节点树。
     *
     * @param  array<int, string>  $allowedTags
     * @param  array<string, array<int, string>>  $allowedAttributes
     * @param  array<int, string>  $allowedSchemes
     * @param  array<int, string>  $allowedStyles
     */
    private static function walk(
        DOMNode $node,
        array $allowedTags,
        array $allowedAttributes,
        array $allowedSchemes,
        array $allowedStyles
    ): void {
        // 先复制子节点列表，遍历时可能移除节点
        $children = [];

        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child instanceof DOMElement) {
                $tag = strtolower($child->nodeName);

                if (! in_array($tag, $allowedTags, true)) {
                    // 危险容器直接丢弃（脚本/样式/框架等）
                    if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'link', 'meta', 'base'], true)) {
                        $node->removeChild($child);
                        continue;
                    }

                    // 其它未知标签解包：保留其文本/子内容，去掉标签本身
                    self::walk($child, $allowedTags, $allowedAttributes, $allowedSchemes, $allowedStyles);

                    while ($child->firstChild) {
                        $node->insertBefore($child->firstChild, $child);
                    }

                    $node->removeChild($child);
                    continue;
                }

                self::cleanAttributes($child, $tag, $allowedAttributes, $allowedSchemes, $allowedStyles);
                self::walk($child, $allowedTags, $allowedAttributes, $allowedSchemes, $allowedStyles);
            }
        }
    }

    /**
     * 清理单个元素的属性。
     *
     * @param  array<string, array<int, string>>  $allowedAttributes
     * @param  array<int, string>  $allowedSchemes
     * @param  array<int, string>  $allowedStyles
     */
    private static function cleanAttributes(
        DOMElement $element,
        string $tag,
        array $allowedAttributes,
        array $allowedSchemes,
        array $allowedStyles
    ): void {
        $allowed = $allowedAttributes[$tag] ?? [];

        $attributes = [];

        foreach ($element->attributes as $attribute) {
            $attributes[] = $attribute->nodeName;
        }

        foreach ($attributes as $name) {
            $lower = strtolower($name);

            // 事件属性一律剔除（onclick 等）
            if (str_starts_with($lower, 'on')) {
                $element->removeAttribute($name);
                continue;
            }

            if (! in_array($lower, $allowed, true)) {
                $element->removeAttribute($name);
                continue;
            }

            $value = (string) $element->getAttribute($name);

            if ($lower === 'style') {
                $cleaned = self::cleanStyleValue($value, $allowedStyles);
                if ($cleaned === null) {
                    $element->removeAttribute($name);
                } else {
                    $element->setAttribute($name, $cleaned);
                }
                continue;
            }

            if (in_array($lower, ['href', 'src'], true) && ! self::isSafeUrl($value, $allowedSchemes)) {
                $element->removeAttribute($name);
            }
        }

        // 外链加固：防 tabnabbing；绝对外链再加 nofollow，避免向第三方传权重
        if ($tag === 'a' && $element->hasAttribute('href') && $element->getAttribute('target') === '_blank') {
            $rel = 'noopener noreferrer';
            if (self::isExternalAbsoluteUrl((string) $element->getAttribute('href'))) {
                $rel .= ' nofollow';
            }
            $element->setAttribute('rel', $rel);
        }

        // 图片：无 src 的空标签直接删掉（避免前台裂图被当成「占位图」）
        if ($tag === 'img') {
            $src = trim((string) $element->getAttribute('src'));
            if ($src === '') {
                $element->parentNode?->removeChild($element);

                return;
            }
            $element->setAttribute('loading', 'lazy');
        }

        // 视频：仅允许站内安全视频路径（或同源 URL），并强制播放安全属性
        if ($tag === 'video') {
            $src = trim((string) $element->getAttribute('src'));
            $normalized = RichEditorVideos::normalizePublicSrc($src);
            if ($src === '' || $normalized === null) {
                $element->parentNode?->removeChild($element);

                return;
            }

            $element->setAttribute('src', $normalized);
            $element->setAttribute('controls', 'controls');
            $element->setAttribute('playsinline', 'playsinline');
            $element->setAttribute('preload', 'metadata');

            if ($element->hasAttribute('poster')) {
                $poster = trim((string) $element->getAttribute('poster'));
                if ($poster === '' || ! RichEditorVideos::isSafePosterUrl($poster)) {
                    $element->removeAttribute('poster');
                }
            }
        }
    }

    /**
     * 仅保留白名单 CSS 声明；拒绝 url()/expression/javascript 等。
     *
     * @param  array<int, string>  $allowedStyles
     */
    private static function cleanStyleValue(string $style, array $allowedStyles): ?string
    {
        if ($allowedStyles === []) {
            return null;
        }

        $kept = [];
        foreach (explode(';', $style) as $declaration) {
            $declaration = trim($declaration);
            if ($declaration === '' || ! str_contains($declaration, ':')) {
                continue;
            }

            [$property, $value] = array_map('trim', explode(':', $declaration, 2));
            $property = strtolower($property);
            if ($property === '' || ! in_array($property, $allowedStyles, true)) {
                continue;
            }

            $valueLower = strtolower($value);
            // 反斜杠可拼出 \75\72\6c( → url(，一律拒绝含 \ 的声明。
            if ($value === ''
                || str_contains($value, '\\')
                || str_contains($valueLower, 'expression')
                || str_contains($valueLower, 'javascript:')
                || str_contains($valueLower, 'vbscript:')
                || str_contains($valueLower, 'url(')
                || str_contains($valueLower, '@import')
                || str_contains($valueLower, 'behavior')
                || str_contains($valueLower, '-moz-binding')
            ) {
                continue;
            }

            $kept[] = $property.': '.$value;
        }

        return $kept === [] ? null : implode('; ', $kept);
    }

    /**
     * URL 是否安全（协议白名单 + 拒绝危险伪协议）。
     *
     * @param  array<int, string>  $allowedSchemes
     */
    private static function isSafeUrl(string $url, array $allowedSchemes): bool
    {
        // 去掉浏览器会忽略的空白与控制字符，防 "java\tscript:" 绕过
        $normalized = strtolower(preg_replace('/[\x00-\x20]+/', '', $url) ?? '');

        if ($normalized === '') {
            return false;
        }

        // 协议相对 URL（//evil.com）可跳到任意主机，一律拒绝。
        if (str_starts_with($normalized, '//')) {
            return false;
        }

        // 站内相对路径与锚点放行（单斜杠，不含 //）
        if (str_starts_with($normalized, '/') || str_starts_with($normalized, '#')) {
            return true;
        }

        foreach (self::DANGEROUS_SCHEMES as $scheme) {
            if (str_starts_with($normalized, $scheme.':')) {
                return false;
            }
        }

        if (! preg_match('#^([a-z0-9+.\-]+):#', $normalized, $matches)) {
            // 无协议的相对地址（如 image.webp）放行
            return true;
        }

        return in_array($matches[1], $allowedSchemes, true);
    }

    /**
     * 是否为指向第三方主机的绝对 URL（相对路径 / 同源不算外链）。
     */
    private static function isExternalAbsoluteUrl(string $url): bool
    {
        $url = trim($url);
        if ($url === '' || str_starts_with($url, '/') || str_starts_with($url, '#')) {
            return false;
        }

        $parts = parse_url($url);
        if (! is_array($parts) || empty($parts['host'])) {
            return false;
        }

        $linkHost = strtolower((string) $parts['host']);
        $appHost = strtolower((string) (parse_url((string) config('app.url'), PHP_URL_HOST) ?: ''));

        if ($appHost === '') {
            return true;
        }

        return $linkHost !== $appHost && ! str_ends_with($linkHost, '.'.$appHost);
    }
}
