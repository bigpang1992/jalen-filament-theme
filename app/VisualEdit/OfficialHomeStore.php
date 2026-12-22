<?php

namespace App\VisualEdit;

use App\Models\Cms\CmsPage;
use App\Models\Cms\CmsProfile;
use App\Support\FrontLocale;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Jalen\FilamentTheme\VisualEdit\Contracts\VisualEditStore;

/** 官网首页白名单文案，写回 cms 页面 / 简介的 i18n 与中文底栏。 */
final class OfficialHomeStore implements VisualEditStore
{
    /** @var array<string, int> */
    private const LIMITS = [
        'home.title' => 180,
        'home.excerpt' => 500,
        'profile.about_lead' => 2000,
        'sustainability.title' => 180,
        'sustainability.excerpt' => 500,
    ];

    public function applyPatches(array $patches): int
    {
        $updated = 0;

        foreach ($patches as $path => $value) {
            if (! is_string($path) || ! isset(self::LIMITS[$path]) || ! is_string($value)) {
                continue;
            }

            $record = $this->record($path);
            if (! $record) {
                continue;
            }

            $field = substr($path, (int) strpos($path, '.') + 1);
            $this->write($record, $field, mb_substr(trim($value), 0, self::LIMITS[$path]));
            $updated++;
        }

        return $updated;
    }

    private function record(string $path): ?Model
    {
        if (str_starts_with($path, 'home.')) {
            return CmsPage::query()->where('kind', 'home')->orderBy('sort')->first()
                ?? CmsPage::query()->where('slug', 'home')->first();
        }

        if (str_starts_with($path, 'profile.')) {
            return CmsProfile::query()->first();
        }

        if (str_starts_with($path, 'sustainability.')) {
            return CmsPage::query()->where('slug', 'sustainability')->first();
        }

        return null;
    }

    private function write(Model $record, string $field, string $value): void
    {
        $locale = FrontLocale::normalize(app()->getLocale());
        $i18n = is_array($record->getAttribute('i18n')) ? $record->getAttribute('i18n') : [];
        $bucket = is_array($i18n[$locale] ?? null) ? $i18n[$locale] : [];
        $bucket[$field] = $value;
        $i18n[$locale] = $bucket;
        $record->setAttribute('i18n', $i18n);

        if (in_array($locale, ['zh_CN', 'zh_TW'], true) && Schema::hasColumn($record->getTable(), $field)) {
            $record->setAttribute($field, $value);
        }

        $record->save();
    }
}
