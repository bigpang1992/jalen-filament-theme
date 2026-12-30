<?php

namespace App\Support;

/**
 * 通用图片 SEO 文件名与 Alt 生成器（无状态）。
 *
 * 规则：
 * 1. 用「标题关键词 + 标签/角度」代替 IMG_8492 等无意义编号；
 * 2. 全小写、连字符分隔、去掉标点与英文停用词；
 * 3. 默认 webp 扩展名，支持自定义扩展名与重名序号消歧。
 */
final class SeoImageName
{
    /** @var list<string> 无意义英文助词，生成 slug 时剔除。 */
    private const STOP_WORDS = ['the', 'a', 'an', 'and', 'of', 'for', 'with'];

    /**
     * 生成 SEO 文件名（含扩展名）。
     */
    public static function make(
        string $title,
        string $tag = '',
        string $extension = 'webp',
        string $fallbackStem = 'image',
    ): string {
        $parts = [self::slug($title)];
        $tagSlug = self::slug($tag);
        if ($tagSlug !== '') {
            $parts[] = $tagSlug;
        }

        $parts = array_values(array_filter($parts, static fn (string $part): bool => $part !== ''));
        $ext = ltrim(strtolower(trim($extension)), '.') ?: 'webp';
        $stem = $parts === [] ? (self::slug($fallbackStem) ?: 'image') : implode('-', $parts);

        return $stem.'.'.$ext;
    }

    /**
     * 解析最终文件名：有自定义词干用自定义，否则回退 SEO 默认。
     */
    public static function resolve(
        string $title,
        string $tag = '',
        ?string $customStem = null,
        string $extension = 'webp',
        string $fallbackStem = 'image',
    ): string {
        $custom = self::slug((string) $customStem);
        $ext = ltrim(strtolower(trim($extension)), '.') ?: 'webp';
        if ($custom !== '') {
            return $custom.'.'.$ext;
        }

        return self::make($title, $tag, $ext, $fallbackStem);
    }

    /**
     * 默认 SEO 文件名词干（不含扩展名）。
     */
    public static function defaultStem(string $title, string $tag = '', string $fallbackStem = 'image'): string
    {
        return pathinfo(self::make($title, $tag, 'webp', $fallbackStem), PATHINFO_FILENAME);
    }

    /**
     * 生成目录/URL 安全的 kebab-case 片段。
     */
    public static function slug(string $value): string
    {
        $value = strtolower(trim($value));
        $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?? '';
        $value = trim($value, '-');

        if ($value === '') {
            return '';
        }

        $words = array_filter(explode('-', $value), static fn (string $word): bool => $word !== '');

        return implode('-', array_filter(
            $words,
            static fn (string $word): bool => ! in_array($word, self::STOP_WORDS, true)
        ));
    }

    /**
     * 判断文件名是否已是 SEO 格式（小写 kebab-case + 指定/常见图片扩展名）。
     */
    public static function isSeoFileName(string $path): bool
    {
        $name = basename($path);

        return preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*\.(?:webp|avif|jpe?g|png)$/', $name) === 1
            && str_contains($name, '-');
    }

    /**
     * 在给定已占用文件名集合内消歧，重名追加 -2、-3…
     *
     * @param  array<int, string>  $reservedBasenames
     */
    public static function deduplicate(string $fileName, array $reservedBasenames): string
    {
        $fileName = strtolower(basename(trim($fileName)));
        if ($fileName === '' || $fileName === '.webp') {
            $fileName = 'image.webp';
        }

        $stem = pathinfo($fileName, PATHINFO_FILENAME);
        $ext = pathinfo($fileName, PATHINFO_EXTENSION);
        $suffix = $ext !== '' ? '.'.$ext : '';
        $reserved = array_flip(array_map(
            static fn (string $name): string => strtolower(basename($name)),
            array_filter($reservedBasenames, static fn (string $name): bool => $name !== '')
        ));

        $candidate = $stem.$suffix;
        $n = 2;
        while (isset($reserved[$candidate])) {
            $candidate = $stem.'-'.$n.$suffix;
            $n++;
            if ($n > 500) {
                $candidate = $stem.'-'.substr(sha1(uniqid((string) mt_rand(), true)), 0, 8).$suffix;
                break;
            }
        }

        return $candidate;
    }

    /**
     * 根据标题与标签生成默认 Alt 文本。
     *
     * @param  array<string, string>  $labels
     */
    public static function defaultAlt(string $title, string $tag = '', array $labels = [], string $fallback = 'Image'): string
    {
        $subject = trim($title);
        $detail = $tag !== '' ? ($labels[$tag] ?? $tag) : '';

        if ($subject !== '' && $detail !== '') {
            return $subject.' '.$detail;
        }

        if ($subject !== '') {
            return $subject;
        }

        return $detail !== '' ? $detail : $fallback;
    }
}
