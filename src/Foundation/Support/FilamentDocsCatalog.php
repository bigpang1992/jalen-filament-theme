<?php

namespace Jalen\FilamentTheme\Foundation\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Filament 5.x 离线文档目录真源：docs/filament/5.x。
 *
 * 索引来自官方 llms.txt；正文为同路径 .md。
 * 不负责下载（见 SyncFilamentDocsCommand），只读盘并组装后台浏览结构。
 */
final class FilamentDocsCatalog
{
    public const VERSION = '5.x';

    public const OFFICIAL_BASE = 'https://filamentphp.com/docs/5.x';

    /**
     * 顶层分组 slug => 中文标签。
     *
     * @var array<string, string>
     */
    private const SECTION_LABELS = [
        'introduction' => '简介',
        'getting-started' => '入门',
        'resources' => 'Resources',
        'tables' => 'Tables',
        'schemas' => 'Schemas',
        'forms' => 'Forms',
        'infolists' => 'Infolists',
        'actions' => 'Actions',
        'notifications' => 'Notifications',
        'widgets' => 'Widgets',
        'panel-configuration' => '面板配置',
        'navigation' => '导航',
        'users' => '用户与鉴权',
        'styling' => '样式',
        'advanced' => '进阶',
        'testing' => '测试',
        'plugins' => '插件开发',
        'components' => 'Blade 组件',
        'deployment' => '部署',
        'upgrade-guide' => '升级指南',
    ];

    public static function rootPath(): string
    {
        return base_path('docs/filament/'.self::VERSION);
    }

    public static function indexPath(): string
    {
        return self::rootPath().DIRECTORY_SEPARATOR.'llms.txt';
    }

    public static function isInstalled(): bool
    {
        return is_file(self::indexPath());
    }

    /**
     * @return list<array{title: string, path: string, section: string}>
     */
    public static function pages(): array
    {
        if (! self::isInstalled()) {
            return [];
        }

        $lines = File::lines(self::indexPath());
        $pages = [];

        foreach ($lines as $line) {
            if (! preg_match('/^\- \[([^\]]+)\]\((https:\/\/filamentphp\.com\/docs\/5\.x\/([^)]+)\.md)\)$/', trim($line), $m)) {
                continue;
            }

            $path = self::normalizePath($m[3]);
            $pages[] = [
                'title' => $m[1],
                'path' => $path,
                'section' => self::sectionOf($path),
            ];
        }

        return $pages;
    }

    /**
     * 按分组整理侧栏：section => [label, items]。
     *
     * @return array<string, array{label: string, items: list<array{title: string, path: string}>}>
     */
    public static function navigation(): array
    {
        $nav = [];

        foreach (self::pages() as $page) {
            $section = $page['section'];
            if (! isset($nav[$section])) {
                $nav[$section] = [
                    'label' => self::SECTION_LABELS[$section] ?? Str::headline($section),
                    'items' => [],
                ];
            }

            $nav[$section]['items'][] = [
                'title' => $page['title'],
                'path' => $page['path'],
            ];
        }

        return $nav;
    }

    public static function sectionLabel(string $section): string
    {
        return self::SECTION_LABELS[$section] ?? Str::headline($section);
    }

    public static function sectionOf(string $path): string
    {
        $path = self::normalizePath($path);
        $parts = explode('/', $path);

        return $parts[0] !== '' ? $parts[0] : 'introduction';
    }

    public static function exists(string $path): bool
    {
        return is_file(self::absolutePath($path));
    }

    public static function absolutePath(string $path): string
    {
        $path = self::normalizePath($path);

        return self::rootPath().DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $path).'.md';
    }

    public static function rawMarkdown(string $path): string
    {
        $file = self::absolutePath($path);

        if (! is_file($file)) {
            throw new RuntimeException('Filament 文档不存在：'.$path);
        }

        return (string) File::get($file);
    }

    /**
     * 渲染为安全 HTML，并把站内文档链改写到后台浏览 URL。
     */
    public static function renderHtml(string $path, string $viewerBaseUrl): string
    {
        $markdown = self::rawMarkdown($path);
        $markdown = self::stripFrontMatter($markdown);
        $markdown = self::normalizeCallouts($markdown);

        $html = Str::markdown($markdown, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);

        return self::rewriteDocLinks($html, $path, rtrim($viewerBaseUrl, '/'));
    }

    public static function pageTitle(string $path): ?string
    {
        foreach (self::pages() as $page) {
            if ($page['path'] === self::normalizePath($path)) {
                return $page['title'];
            }
        }

        if (! self::exists($path)) {
            return null;
        }

        $markdown = self::stripFrontMatter(self::rawMarkdown($path));
        if (preg_match('/^#\s+(.+)$/m', $markdown, $m)) {
            return trim($m[1]);
        }

        return self::normalizePath($path);
    }

    public static function officialUrl(string $path): string
    {
        return self::OFFICIAL_BASE.'/'.self::normalizePath($path);
    }

    public static function defaultPath(): ?string
    {
        $pages = self::pages();

        return $pages[0]['path'] ?? null;
    }

    public static function normalizePath(string $path): string
    {
        $path = str_replace('\\', '/', trim($path));
        $path = ltrim($path, '/');
        $path = preg_replace('#\.md$#i', '', $path) ?? $path;
        $path = preg_replace('#/+#', '/', $path) ?? $path;

        if ($path === '' || str_contains($path, '..')) {
            throw new RuntimeException('非法文档路径');
        }

        return $path;
    }

    private static function stripFrontMatter(string $markdown): string
    {
        if (! str_starts_with(ltrim($markdown), '---')) {
            return $markdown;
        }

        if (preg_match('/\A---\s*\R.*?\R---\s*\R(.*)\z/s', ltrim($markdown), $m)) {
            return ltrim($m[1]);
        }

        return $markdown;
    }

    private static function normalizeCallouts(string $markdown): string
    {
        return (string) preg_replace(
            '/^>\s*\[!(NOTE|TIP|IMPORTANT|WARNING|CAUTION)\]\s*$/mi',
            '> **$1**',
            $markdown
        );
    }

    private static function rewriteDocLinks(string $html, string $currentPath, string $viewerBaseUrl): string
    {
        return (string) preg_replace_callback(
            '/href="([^"]+)"/i',
            function (array $m) use ($currentPath, $viewerBaseUrl): string {
                $href = html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5);
                $resolved = self::resolveDocHref($href, $currentPath);

                if ($resolved === null) {
                    return $m[0];
                }

                $url = $viewerBaseUrl.(str_contains($viewerBaseUrl, '?') ? '&' : '?').'p='.rawurlencode($resolved);

                return 'href="'.e($url).'"';
            },
            $html
        );
    }

    private static function resolveDocHref(string $href, string $currentPath): ?string
    {
        if ($href === '' || str_starts_with($href, '#') || str_starts_with($href, 'mailto:')) {
            return null;
        }

        if (preg_match('#^https?://filamentphp\.com/docs/5\.x/(.+)$#i', $href, $m)) {
            return self::normalizePath($m[1]);
        }

        if (preg_match('#^https?://#i', $href)) {
            return null;
        }

        $pathOnly = explode('#', $href, 2)[0];
        if ($pathOnly === '') {
            return null;
        }

        $baseDir = str_contains($currentPath, '/')
            ? Str::beforeLast($currentPath, '/')
            : '';

        $joined = $baseDir === ''
            ? $pathOnly
            : $baseDir.'/'.$pathOnly;

        $parts = [];
        foreach (explode('/', $joined) as $part) {
            if ($part === '' || $part === '.') {
                continue;
            }
            if ($part === '..') {
                array_pop($parts);

                continue;
            }
            $parts[] = $part;
        }

        try {
            return self::normalizePath(implode('/', $parts));
        } catch (RuntimeException) {
            return null;
        }
    }
}
