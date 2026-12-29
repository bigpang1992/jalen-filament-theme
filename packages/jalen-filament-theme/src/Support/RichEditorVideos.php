<?php

namespace Jalen\FilamentTheme\Support;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Facades\Storage;
use Jalen\FilamentTheme\RichContent\VideoBlock;

/**
 * 富文本视频：入库展开为本站 <video>，回填编辑器时还原为 Filament 自定义块。
 * 仅接受站内安全前缀（默认 /storage/ 与 /uploads/）或同源 URL；不误删宿主其它自定义块。
 */
final class RichEditorVideos
{
    public const BLOCK_ID = 'video';

    public const FIGURE_CLASS = 'jalen-rich-video';

    /** @var list<string> 兼容历史/业务仓库的包裹类名 */
    public const KNOWN_FIGURE_CLASSES = ['jalen-rich-video', 'ft-rich-video'];

    /** @var list<string> */
    public const EXTENSIONS = ['mp4', 'webm', 'mov'];

    /** @var list<string> */
    public const MIMES = ['video/mp4', 'video/webm', 'video/quicktime'];

    /** @var list<string> */
    public const DEFAULT_ALLOWED_PREFIXES = ['storage/', 'uploads/'];

    public const DEFAULT_DISK = 'public';

    public const DEFAULT_DIRECTORY = 'editor-video';

    public const DEFAULT_MAX_KB = 51200;

    public const MAX_CAPTION_LENGTH = 200;

    public static function enabled(): bool
    {
        return (bool) config('security.rich_video.enabled', true);
    }

    public static function disk(): string
    {
        $configured = trim((string) config('security.rich_video.disk', self::DEFAULT_DISK));
        $disks = config('filesystems.disks', []);

        return $configured !== '' && is_array($disks) && array_key_exists($configured, $disks)
            ? $configured
            : self::DEFAULT_DISK;
    }

    public static function directory(): string
    {
        $configured = trim(str_replace('\\', '/', (string) config('security.rich_video.directory', self::DEFAULT_DIRECTORY)), '/');

        return ($configured === '' || self::hasTraversal($configured) || preg_match('/[\x00-\x1f]/', $configured) === 1)
            ? self::DEFAULT_DIRECTORY
            : $configured;
    }

    public static function datedDirectory(): string
    {
        return self::directory().'/'.date('Ymd');
    }

    /** @return list<string> */
    public static function allowedPrefixes(): array
    {
        $configured = config('security.rich_video.allowed_prefixes', self::DEFAULT_ALLOWED_PREFIXES);
        if (! is_array($configured)) {
            return self::DEFAULT_ALLOWED_PREFIXES;
        }

        $prefixes = [];
        foreach ($configured as $prefix) {
            if (! is_string($prefix)) {
                continue;
            }
            $normalized = trim(str_replace('\\', '/', $prefix), '/');
            if ($normalized !== '' && ! self::hasTraversal($normalized) && preg_match('/[\x00-\x1f]/', $normalized) !== 1) {
                $prefixes[] = $normalized.'/';
            }
        }

        return $prefixes !== [] ? array_values(array_unique($prefixes)) : self::DEFAULT_ALLOWED_PREFIXES;
    }

    public static function videoMaxKilobytes(?int $desiredKb = null): int
    {
        $desired = $desiredKb ?? (int) config('security.rich_video.max_kilobytes', self::DEFAULT_MAX_KB);
        $limits = [$desired > 0 ? $desired : self::DEFAULT_MAX_KB];

        $uploadMax = AdminUpload::phpUploadMaxKilobytes();
        if ($uploadMax > 0) {
            $limits[] = $uploadMax;
        }

        $postMaxKb = (int) floor(AdminUpload::iniToBytes((string) ini_get('post_max_size')) / 1024);
        if ($postMaxKb > 0) {
            $limits[] = $postMaxKb;
        }

        return max(1, min($limits));
    }

    public static function expandCustomBlocks(string $html): string
    {
        if ($html === '' || ! str_contains($html, 'data-type')) {
            return $html;
        }

        $parsed = self::loadFragment($html);
        if ($parsed === null) {
            return $html;
        }

        [$document, $root] = $parsed;
        $nodes = (new DOMXPath($document))->query('.//div[@data-type="customBlock"]', $root);
        if ($nodes === false || $nodes->length === 0) {
            return $html;
        }

        $blocks = array_values(array_filter(iterator_to_array($nodes), static fn ($n): bool => $n instanceof DOMElement));
        $changed = false;

        foreach ($blocks as $block) {
            // 非 video 自定义块原样保留，避免破坏宿主业务自定义块。
            if (trim($block->getAttribute('data-id')) !== self::BLOCK_ID) {
                continue;
            }

            $config = json_decode($block->getAttribute('data-config'), true);
            $replacementHtml = (json_last_error() === JSON_ERROR_NONE && is_array($config))
                ? (string) (VideoBlock::toHtml($config, []) ?? '')
                : '';

            self::replaceNodeWithHtml($document, $block, $replacementHtml);
            $changed = true;
        }

        return $changed ? self::innerHtml($document, $root) : $html;
    }

    public static function toEditorHtml(string $html): string
    {
        if ($html === '' || ! self::mightContainVideo($html)) {
            return $html;
        }

        $parsed = self::loadFragment($html);
        if ($parsed === null) {
            return $html;
        }

        [$document, $root] = $parsed;
        $xpath = new DOMXPath($document);
        $changed = false;
        $handledVideos = [];

        foreach (self::collectVideoFigures($xpath, $root) as $figure) {
            $video = $figure->getElementsByTagName('video')->item(0);
            if (! $video instanceof DOMElement) {
                continue;
            }

            $publicSrc = self::normalizePublicSrc($video->getAttribute('src'));
            if ($publicSrc === null) {
                continue;
            }

            $handledVideos[] = $video;
            if (! self::figureOnlyHoldsVideoAndCaption($figure)) {
                $video->parentNode?->replaceChild(self::createEditorBlock($document, $publicSrc, ''), $video);
                $changed = true;

                continue;
            }

            $caption = self::extractCaption($figure);
            $figure->parentNode?->replaceChild(self::createEditorBlock($document, $publicSrc, $caption), $figure);
            $changed = true;
        }

        $videoNodes = $xpath->query('.//video', $root);
        if ($videoNodes !== false) {
            $standalone = array_values(array_filter(
                iterator_to_array($videoNodes),
                static fn ($n): bool => $n instanceof DOMElement && ! in_array($n, $handledVideos, true),
            ));

            foreach ($standalone as $video) {
                $publicSrc = self::normalizePublicSrc($video->getAttribute('src'));
                if ($video->parentNode === null || $publicSrc === null) {
                    continue;
                }

                $video->parentNode->replaceChild(self::createEditorBlock($document, $publicSrc, ''), $video);
                $changed = true;
            }
        }

        return $changed ? self::innerHtml($document, $root) : $html;
    }

    public static function sanitizeCaption(mixed $caption): string
    {
        if (! is_string($caption) && ! is_numeric($caption)) {
            return '';
        }

        $text = trim(strip_tags((string) $caption));

        return $text === '' ? '' : mb_substr($text, 0, self::MAX_CAPTION_LENGTH);
    }

    public static function isAllowedSrc(string $url): bool
    {
        return self::normalizePublicSrc($url) !== null;
    }

    public static function isSafePosterUrl(string $url): bool
    {
        $url = trim($url);
        if ($url === '' || preg_match('/[\x00-\x1f]/', $url) === 1) {
            return false;
        }

        $url = self::stripSameOrigin($url);
        if ($url === null) {
            return false;
        }

        $normalized = str_replace('\\', '/', $url);

        return str_starts_with($normalized, '/')
            && ! str_starts_with($normalized, '//')
            && ! self::hasTraversal($normalized);
    }

    /** 把 FileUpload 落盘路径或已存公开 URL 归一化为站内公开播放 URL（/storage/... 或 /uploads/...）。 */
    public static function publicUrlFromStoredPath(string $stored, ?string $disk = null): ?string
    {
        $stored = trim($stored);
        if ($stored === '') {
            return null;
        }

        if (($direct = self::normalizePublicSrc($stored)) !== null) {
            return $direct;
        }

        $stored = str_replace('\\', '/', $stored);
        if (preg_match('#^(?:https?:)?//#i', $stored) === 1
            || preg_match('#^[a-z][a-z0-9+.\-]*:#i', $stored) === 1
            || self::hasTraversal($stored)
            || preg_match('/[\x00-\x1f]/', $stored) === 1
        ) {
            return null;
        }

        $cleanPath = ltrim($stored, '/');
        if ($cleanPath === '' || ! self::hasAllowedExtension($cleanPath)) {
            return null;
        }

        $prefix = self::diskPublicPrefix($disk !== null && $disk !== '' ? $disk : self::disk());
        $candidate = ($prefix !== '' && ! str_starts_with($cleanPath, $prefix))
            ? '/'.$prefix.$cleanPath
            : '/'.$cleanPath;

        return self::normalizePublicSrc($candidate);
    }

    /** 把公开播放 URL（如 /storage/editor-video/...）还原为 FileUpload 所需的 disk 内相对路径。 */
    public static function storedPathFromPublicSrc(string $publicSrc, ?string $disk = null): string
    {
        $normalized = self::normalizePublicSrc($publicSrc);
        if ($normalized === null) {
            return '';
        }

        $relative = ltrim($normalized, '/');
        $prefix = self::diskPublicPrefix($disk !== null && $disk !== '' ? $disk : self::disk());

        return ($prefix !== '' && str_starts_with($relative, $prefix))
            ? substr($relative, strlen($prefix))
            : $relative;
    }

    public static function normalizePublicSrc(string $url): ?string
    {
        $url = trim($url);
        if ($url === '' || preg_match('/[\x00-\x1f]/', $url) === 1) {
            return null;
        }

        $url = self::stripSameOrigin($url);
        if ($url === null) {
            return null;
        }

        $url = str_replace('\\', '/', $url);
        $pathOnly = (string) (preg_split('/[?#]/', $url, 2)[0] ?? '');
        if ($pathOnly === '' || str_starts_with($url, '//') || self::hasTraversal($pathOnly)) {
            return null;
        }

        $path = ltrim($pathOnly, '/');
        if ($path === '' || ! self::startsWithAllowedPrefix($path) || ! self::hasAllowedExtension($path)) {
            return null;
        }

        return '/'.$path;
    }

    public static function firstStoredPath(mixed $value): string
    {
        if (is_array($value)) {
            $value = reset($value);
            if (is_array($value)) {
                $value = $value['path'] ?? $value['src'] ?? '';
            }
        }

        return is_string($value) ? trim($value) : '';
    }

    private static function mightContainVideo(string $html): bool
    {
        if (str_contains($html, '<video')) {
            return true;
        }

        foreach (self::KNOWN_FIGURE_CLASSES as $class) {
            if (str_contains($html, $class)) {
                return true;
            }
        }

        return false;
    }

    /** 绝对 URL 仅允许与当前应用或当前请求同源；异源或非 http(s) 协议一律返回 null。 */
    private static function stripSameOrigin(string $url): ?string
    {
        if (preg_match('#^[a-z][a-z0-9+.\-]*:#i', $url, $schemeMatch) !== 1) {
            return $url;
        }

        $scheme = strtolower(rtrim($schemeMatch[0], ':'));
        if (! in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        $parts = parse_url($url);
        if (! is_array($parts) || empty($parts['host'])) {
            return null;
        }

        $linkHost = strtolower((string) $parts['host']);
        $allowedHosts = array_filter([
            strtolower((string) (parse_url((string) config('app.url'), PHP_URL_HOST) ?: '')),
            app()->bound('request') ? strtolower(request()->getHost()) : '',
        ]);

        if (! in_array($linkHost, $allowedHosts, true)) {
            return null;
        }

        $path = (string) ($parts['path'] ?? '');

        return $path !== '' ? $path : null;
    }

    private static function hasTraversal(string $path): bool
    {
        foreach ([$path, rawurldecode($path)] as $candidate) {
            $normalized = str_replace('\\', '/', $candidate);
            if (str_contains($normalized, '..') || str_contains($normalized, "\0")) {
                return true;
            }
        }

        return false;
    }

    private static function startsWithAllowedPrefix(string $relativePath): bool
    {
        foreach (self::allowedPrefixes() as $prefix) {
            if (str_starts_with($relativePath, $prefix)) {
                return true;
            }
        }

        return false;
    }

    private static function hasAllowedExtension(string $path): bool
    {
        return in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), self::EXTENSIONS, true);
    }

    private static function diskPublicPrefix(string $disk): string
    {
        $configuredUrl = config('filesystems.disks.'.$disk.'.url');
        $rawUrl = is_string($configuredUrl) ? $configuredUrl : null;

        if ($rawUrl === null) {
            try {
                $rawUrl = Storage::disk($disk)->url('');
            } catch (\Throwable) {
                return '';
            }
        }

        $prefix = trim((string) (parse_url($rawUrl, PHP_URL_PATH) ?: ''), '/');

        return $prefix !== '' ? $prefix.'/' : '';
    }

    /** @return list<DOMElement> */
    private static function collectVideoFigures(DOMXPath $xpath, DOMElement $root): array
    {
        $conditions = array_map(
            static fn (string $class): string => 'contains(concat(" ", normalize-space(@class), " "), " '.$class.' ")',
            self::KNOWN_FIGURE_CLASSES,
        );

        $nodes = $xpath->query('.//figure['.implode(' or ', $conditions).']', $root);

        return $nodes === false
            ? []
            : array_values(array_filter(iterator_to_array($nodes), static fn ($n): bool => $n instanceof DOMElement));
    }

    private static function figureOnlyHoldsVideoAndCaption(DOMElement $figure): bool
    {
        $videoCount = 0;
        foreach ($figure->childNodes as $child) {
            if ($child->nodeType === XML_TEXT_NODE && trim((string) $child->textContent) === '') {
                continue;
            }
            if (! $child instanceof DOMElement) {
                return false;
            }

            $tag = strtolower($child->nodeName);
            if ($tag === 'video') {
                $videoCount++;
            } elseif ($tag !== 'figcaption') {
                return false;
            }
        }

        return $videoCount === 1;
    }

    private static function extractCaption(DOMElement $figure): string
    {
        $figcaption = $figure->getElementsByTagName('figcaption')->item(0);

        return $figcaption instanceof DOMElement ? self::sanitizeCaption($figcaption->textContent) : '';
    }

    private static function createEditorBlock(DOMDocument $document, string $publicSrc, string $caption): DOMElement
    {
        $encoded = json_encode([
            'src' => self::storedPathFromPublicSrc($publicSrc),
            'caption' => self::sanitizeCaption($caption),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $block = $document->createElement('div');
        $block->setAttribute('data-type', 'customBlock');
        $block->setAttribute('data-id', self::BLOCK_ID);
        $block->setAttribute('data-config', is_string($encoded) ? $encoded : '{}');

        return $block;
    }

    /** @return array{0: DOMDocument, 1: DOMElement}|null */
    private static function loadFragment(string $html): ?array
    {
        $previous = libxml_use_internal_errors(true);
        try {
            $document = new DOMDocument('1.0', 'UTF-8');
            $loaded = $document->loadHTML(
                '<?xml encoding="UTF-8"><div id="__rich_video_root__">'.$html.'</div>',
                LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD,
            );
            libxml_clear_errors();
        } finally {
            libxml_use_internal_errors($previous);
        }

        $root = $loaded ? (new DOMXPath($document))->query('//div[@id="__rich_video_root__"]')->item(0) : null;

        return $root instanceof DOMElement ? [$document, $root] : null;
    }

    private static function innerHtml(DOMDocument $document, DOMElement $root): string
    {
        $output = '';
        foreach ($root->childNodes as $child) {
            $saved = $document->saveHTML($child);
            if (is_string($saved)) {
                $output .= $saved;
            }
        }

        return $output;
    }

    private static function replaceNodeWithHtml(DOMDocument $document, DOMElement $node, string $html): void
    {
        $parent = $node->parentNode;
        if ($parent === null) {
            return;
        }

        $parsed = trim($html) !== '' ? self::loadFragment($html) : null;
        if ($parsed !== null) {
            [, $fragmentRoot] = $parsed;
            while ($fragmentRoot->firstChild) {
                $child = $fragmentRoot->firstChild;
                $parent->insertBefore($document->importNode($child, true), $node);
                $fragmentRoot->removeChild($child);
            }
        }

        $parent->removeChild($node);
    }
}
