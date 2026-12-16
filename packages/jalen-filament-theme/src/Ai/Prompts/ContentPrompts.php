<?php

namespace Jalen\FilamentTheme\Ai\Prompts;

use Jalen\FilamentTheme\Ai\Models\AiSetting;
use Jalen\FilamentTheme\Foundation\Models\SiteSetting;

final class ContentPrompts
{
    public static function toneLabel(?string $tone = null): string
    {
        $tone ??= AiSetting::current()->tone;

        return match ($tone) {
            'friendly' => '亲和、口语自然',
            'concise' => '简洁克制、少形容词',
            default => '专业、清晰、可信',
        };
    }

    public static function brandContext(): string
    {
        $name = SiteSetting::current()->brandName((string) config('app.name', '站点'));

        return "站点品牌名：{$name}。语气：".self::toneLabel().'。';
    }

    /**
     * @return list<array{role: string, content: string}>
     */
    public static function generate(string $fieldKind, string $brief, ?string $locale = null): array
    {
        $locale ??= (string) AiSetting::current()->default_locale;
        $kindHint = match ($fieldKind) {
            'title' => '写一个标题，单行，不超过 60 字，不要引号。',
            'body' => '写正文。若适合网页编辑器，可用简单 HTML 段落（p/ul/li/strong），不要 markdown 代码块。',
            'note' => '写一段简短备注或联系说明，2～4 句。',
            default => '写一段合适长度的文案。',
        };

        return [
            [
                'role' => 'system',
                'content' => self::brandContext()."输出语言：{$locale}。只输出最终文案，不要解释。",
            ],
            [
                'role' => 'user',
                'content' => "任务：{$kindHint}\n要点：\n{$brief}",
            ],
        ];
    }

    /**
     * @return list<array{role: string, content: string}>
     */
    public static function rewrite(string $source, string $extra = '', ?string $locale = null): array
    {
        $locale ??= (string) AiSetting::current()->default_locale;
        $extraLine = filled($extra) ? "额外要求：{$extra}\n" : '';

        return [
            [
                'role' => 'system',
                'content' => self::brandContext()."输出语言：{$locale}。润色原文：通顺、去口水词、保持原意。只输出润色后正文。",
            ],
            [
                'role' => 'user',
                'content' => "{$extraLine}原文：\n{$source}",
            ],
        ];
    }

    /**
     * @return list<array{role: string, content: string}>
     */
    public static function seo(string $title, string $content, ?string $locale = null): array
    {
        $locale ??= (string) AiSetting::current()->default_locale;
        $excerpt = mb_substr(strip_tags($content), 0, 1200);

        return [
            [
                'role' => 'system',
                'content' => self::brandContext()
                    ."输出语言：{$locale}。根据标题与正文生成 SEO。"
                    .'严格输出两行：第一行 seo_title=…（≤60字）；第二行 seo_description=…（≤160字）。不要其它文字。',
            ],
            [
                'role' => 'user',
                'content' => "标题：{$title}\n正文摘要：\n{$excerpt}",
            ],
        ];
    }

    /**
     * @return list<array{role: string, content: string}>
     */
    public static function translate(string $source, string $targetLocale, string $extra = ''): array
    {
        $extraLine = filled($extra) ? "额外要求：{$extra}\n" : '';

        return [
            [
                'role' => 'system',
                'content' => self::brandContext()
                    ."将用户文本翻译为 {$targetLocale}。保持原有格式（含简单 HTML）。只输出译文。",
            ],
            [
                'role' => 'user',
                'content' => "{$extraLine}{$source}",
            ],
        ];
    }

    /**
     * @return array{seo_title: string, seo_description: string}
     */
    public static function parseSeoResponse(string $raw): array
    {
        $title = '';
        $description = '';

        foreach (preg_split('/\R/', $raw) ?: [] as $line) {
            $line = trim($line);
            if (preg_match('/^seo_title\s*=\s*(.+)$/iu', $line, $m)) {
                $title = trim($m[1]);
            } elseif (preg_match('/^seo_description\s*=\s*(.+)$/iu', $line, $m)) {
                $description = trim($m[1]);
            }
        }

        if ($title === '' && $description === '') {
            $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', $raw) ?: [])));
            $title = $lines[0] ?? '';
            $description = $lines[1] ?? '';
        }

        return [
            'seo_title' => mb_substr($title, 0, 60),
            'seo_description' => mb_substr($description, 0, 160),
        ];
    }
}
