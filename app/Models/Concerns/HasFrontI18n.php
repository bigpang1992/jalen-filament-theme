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

            return $value;
        }

        $fallback = $this->{$field} ?? $default;

        return $fallback ?? $default;
    }

    /**
     * @return list<string>
     */
    private function i18nCandidates(string $locale): array
    {
        $codes = [$locale];
        if ($locale === 'zh_TW') {
            $codes[] = 'zh_CN';
        }

        return array_values(array_unique($codes));
    }
}
