<?php

namespace App\Models\Concerns;

use App\Support\FrontLocale;

trait HasFrontI18n
{
    public function t(string $field, mixed $default = null): mixed
    {
        $locale = FrontLocale::normalize(app()->getLocale());
        $i18n = is_array($this->i18n ?? null) ? $this->i18n : [];

        foreach ($this->i18nCandidates($locale) as $code) {
            if (! isset($i18n[$code]) || ! is_array($i18n[$code])) {
                continue;
            }
            if (! array_key_exists($field, $i18n[$code])) {
                continue;
            }
            $value = $i18n[$code][$field];
            if ($value === null || $value === '' || $value === []) {
                continue;
            }
            if (! $this->codeAllowsHan($code) && $this->containsHan($value)) {
                continue;
            }
            if ($code === 'ja' && is_string($value) && $value === (string) ($this->{$field} ?? '') && $this->containsHan($value)) {
                continue;
            }

            return $value;
        }

        $fallback = $this->{$field} ?? $default;
        if (! in_array($locale, ['zh_CN', 'zh_TW'], true) && $this->containsHan($fallback)) {
            return $default;
        }

        return $fallback ?? $default;
    }

    /** sitemap 用：该语言是否有可单独列出的译文（默认语言始终可列）。 */
    public function hasLocaleCopy(string $locale): bool
    {
        $locale = FrontLocale::normalize($locale);
        if ($locale === FrontLocale::defaultCode()) {
            return true;
        }

        $i18n = is_array($this->i18n ?? null) ? $this->i18n : [];
        $codes = [$locale];
        if ($locale === 'zh_TW') {
            $codes[] = 'zh_CN';
        }
        foreach ($codes as $code) {
            if (! isset($i18n[$code]) || ! is_array($i18n[$code])) {
                continue;
            }
            foreach (['title', 'headline', 'name'] as $field) {
                $value = $i18n[$code][$field] ?? null;
                if (is_string($value) && trim($value) !== '') {
                    if (! $this->codeAllowsHan($code) && $this->containsHan($value)) {
                        continue;
                    }

                    return true;
                }
            }
            $headline = $i18n[$code]['blocks']['hero']['headline'] ?? null;
            if (is_string($headline) && trim($headline) !== '') {
                return true;
            }
        }

        if ($locale === 'zh_TW') {
            return filled($this->title ?? null) || filled($this->name ?? null);
        }

        return false;
    }

    /**
     * @return list<string>
     */
    private function i18nCandidates(string $locale): array
    {
        $codes = [$locale];
        if ($locale === 'zh_TW') {
            $codes[] = 'zh_CN';
        } elseif ($locale !== 'zh_CN' && $locale !== 'en') {
            $codes[] = 'en';
        }

        return array_values(array_unique($codes));
    }

    private function codeAllowsHan(string $code): bool
    {
        return in_array($code, ['zh_CN', 'zh_TW', 'ja'], true);
    }

    private function containsHan(mixed $value): bool
    {
        if (is_string($value)) {
            return (bool) preg_match('/\p{Han}/u', $value);
        }
        if (! is_array($value)) {
            return false;
        }
        foreach ($value as $item) {
            if ($this->containsHan($item)) {
                return true;
            }
        }

        return false;
    }
}
