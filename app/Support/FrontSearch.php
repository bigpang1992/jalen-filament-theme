<?php

namespace App\Support;

use App\Models\Cms\CmsArticle;
use App\Models\Cms\CmsCase;
use App\Models\Cms\CmsPage;
use App\Models\Cms\CmsProduct;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

final class FrontSearch
{
    /**
     * @return array{pages: Collection<int, CmsPage>, articles: Collection<int, CmsArticle>, products: Collection<int, CmsProduct>, cases: Collection<int, CmsCase>}
     */
    public static function query(string $term): array
    {
        $term = trim($term);
        $empty = [
            'pages' => collect(),
            'articles' => collect(),
            'products' => collect(),
            'cases' => collect(),
        ];

        if ($term === '') {
            return $empty;
        }

        return [
            'pages' => self::match(CmsPage::query()->published(), $term, ['title', 'excerpt']),
            'articles' => self::match(CmsArticle::query()->published(), $term, ['title', 'excerpt']),
            'products' => Schema::hasTable('cms_products')
                ? self::match(CmsProduct::query()->published(), $term, ['title', 'excerpt'])
                : collect(),
            'cases' => self::match(CmsCase::query()->published(), $term, ['title', 'excerpt']),
        ];
    }

    /**
     * @param  Builder<Model>  $query
     * @param  list<string>  $fields
     * @return Collection<int, Model>
     */
    private static function match(Builder $query, string $term, array $fields): Collection
    {
        $locale = FrontLocale::normalize(app()->getLocale());
        $like = '%'.addcslashes($term, '%_\\').'%';

        $query->where(function (Builder $outer) use ($fields, $like, $locale): void {
            foreach ($fields as $field) {
                $outer->orWhere($field, 'like', $like);
            }

            $codes = array_values(array_unique([$locale, 'zh_CN', FrontLocale::DEFAULT]));
            foreach ($codes as $code) {
                foreach ($fields as $field) {
                    $outer->orWhere('i18n->'.$code.'->'.$field, 'like', $like);
                }
            }
        });

        return $query->limit(20)->get();
    }
}
