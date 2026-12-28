<?php

declare(strict_types=1);

namespace App\Support\FrontPage;

use App\Models\Shop\Brand;
use App\Models\Shop\ProductCategory;
use App\Support\Mobile\FrontDevice;
use App\Support\ShopCatalog;
use Closure;
use Illuminate\Support\Collection;

/** 商品列表的筛选参数、排序与筛选项。 */
final class ShopListing
{
    private const SORTS = [
        '' => 'front.shop.sort_default',
        'hot' => 'front.shop.hot',
        'new' => 'front.shop.newest',
        'pick' => 'front.shop.pick',
        'price_asc' => 'front.shop.sort_price_asc',
        'price_desc' => 'front.shop.sort_price_desc',
        'name_asc' => 'front.shop.sort_name_asc',
        'name_desc' => 'front.shop.sort_name_desc',
        'sales_asc' => 'front.shop.sort_sales_asc',
    ];

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function build(array $data): array
    {
        /** @var ProductCategory|null $category */
        $category = $data['category'] ?? null;
        /** @var Brand|null $brand */
        $brand = $data['brand'] ?? null;
        /** @var Collection<int, ProductCategory> $categories */
        $categories = $data['categories'];
        $attrFilters = $data['attrFilters'] ?? [];
        $sort = (string) ($data['sort'] ?? '');

        $attrQuery = [];
        foreach ($attrFilters as $attrId => $attrValue) {
            $attrQuery[$attrId] = ShopCatalog::attrQueryValue((string) $attrValue);
        }
        $filter = array_filter([
            'category' => $category?->slug,
            'brand' => $brand?->slug,
            'attr' => $attrQuery ?: null,
        ]);
        $listQuery = self::queryBuilder($filter, $sort);
        $subs = self::siblings($category, $categories);

        $page = [
            'title' => $category
                ? ShopCatalog::categoryName((string) $category->slug, $category->name)
                : __('front.shop.all_products'),
            'description' => __('front.shop.home_lead'),
            'attrFilters' => $attrFilters,
            'attrQuery' => $attrQuery,
            'filter' => $filter,
            'listQuery' => $listQuery,
            'subs' => $subs,
        ];
        if (! FrontDevice::isMobile()) {
            return $page;
        }

        return $page + [
            'sortOptions' => self::sortOptions($listQuery, $sort),
            'filterGroups' => [
                ...self::categoryGroups($categories, $category, $subs, $listQuery),
                ...self::brandGroups($data['brands'] ?? null, $brand, $listQuery),
                ...self::attributeGroups($data['filterAttributes'] ?? collect(), $attrFilters, $listQuery),
            ],
            'activeFilters' => (int) ($category !== null) + (int) ($brand !== null) + count($attrFilters),
        ];
    }

    /**
     * @param  array<string, mixed>  $filter
     * @return Closure(array<string, mixed>=): array<string, mixed>
     */
    private static function queryBuilder(array $filter, string $sort): Closure
    {
        return static function (array $overrides = []) use ($filter, $sort): array {
            $query = $filter;
            if ($sort !== '') {
                $query['sort'] = $sort;
            }
            foreach ($overrides as $key => $value) {
                if ($value === null || $value === '' || $value === []) {
                    unset($query[$key]);
                } else {
                    $query[$key] = $value;
                }
            }

            return $query;
        };
    }

    /**
     * @param  Collection<int, ProductCategory>  $categories
     * @return Collection<int, ProductCategory>
     */
    private static function siblings(?ProductCategory $category, Collection $categories): Collection
    {
        if (! $category) {
            return collect();
        }

        return $category->parent_id
            ? ($categories->firstWhere('id', $category->parent_id)->children ?? $category->children)
            : $category->children;
    }

    /** @return list<array{label: string, url: string, active: bool}> */
    private static function sortOptions(Closure $listQuery, string $sort): array
    {
        $options = [];
        foreach (self::SORTS as $value => $label) {
            $value = (string) $value;
            $options[] = self::option(__($label), $listQuery(['sort' => $value === '' ? null : $value]), $sort === $value);
        }

        return $options;
    }

    /**
     * @param  Collection<int, ProductCategory>  $categories
     * @param  Collection<int, ProductCategory>  $subs
     * @return list<array{title: string, options: list<array{label: string, url: string, active: bool}>, children: list<array{title: string, open: bool, options: list<array{label: string, url: string, active: bool}>}>}>
     */
    private static function categoryGroups(Collection $categories, ?ProductCategory $category, Collection $subs, Closure $listQuery): array
    {
        $options = [[
            'label' => (string) __('front.cms.all_categories'),
            'url' => route('front.cms.products'),
            'active' => ! $category,
        ]];
        $children = [];
        foreach ($categories as $item) {
            $active = $category && ($category->id === $item->id || (int) $category->parent_id === (int) $item->id);
            $options[] = self::categoryOption($item, (bool) $active, $listQuery);
            if ($item->children->isNotEmpty()) {
                $children[] = [
                    'title' => ShopCatalog::categoryName((string) $item->slug, $item->name),
                    'open' => (bool) $active,
                    'options' => self::childOptions($item->children, $category, $listQuery),
                ];
            }
        }

        $groups = [['title' => (string) __('front.cms.category'), 'options' => $options, 'children' => $children]];
        if ($subs->isNotEmpty() && $category?->parent_id) {
            $groups[] = [
                'title' => (string) __('front.shop.all_categories'),
                'options' => self::childOptions($subs, $category, $listQuery),
                'children' => [],
            ];
        }

        return $groups;
    }

    /**
     * @param  Collection<int, ProductCategory>  $children
     * @return list<array{label: string, url: string, active: bool}>
     */
    private static function childOptions(Collection $children, ?ProductCategory $category, Closure $listQuery): array
    {
        return $children
            ->map(static fn (ProductCategory $child): array => self::categoryOption($child, $category && $category->id === $child->id, $listQuery))
            ->values()
            ->all();
    }

    /** @return array{label: string, url: string, active: bool} */
    private static function categoryOption(ProductCategory $item, bool $active, Closure $listQuery): array
    {
        return self::option(
            ShopCatalog::categoryName((string) $item->slug, $item->name),
            $listQuery(['category' => $item->slug]),
            $active,
        );
    }

    /**
     * @param  Collection<int, Brand>|null  $brands
     * @return list<array{title: string, options: list<array{label: string, url: string, active: bool}>, children: list<never>}>
     */
    private static function brandGroups(?Collection $brands, ?Brand $brand, Closure $listQuery): array
    {
        if (empty($brands) || $brands->isEmpty()) {
            return [];
        }

        $options = [self::option(__('front.shop.all_brands'), $listQuery(['brand' => null]), empty($brand))];
        foreach ($brands as $item) {
            $options[] = self::option(
                ShopCatalog::brandName((string) $item->slug, $item->name),
                $listQuery(['brand' => $item->slug]),
                ! empty($brand) && $brand->id === $item->id,
            );
        }

        return [['title' => (string) __('front.shop.brand'), 'options' => $options, 'children' => []]];
    }

    /**
     * @param  iterable<array{attribute: mixed, values: iterable<string>}>  $rows
     * @param  array<int, string>  $attrFilters
     * @return list<array{title: string, options: list<array{label: string, url: string, active: bool}>, children: list<never>}>
     */
    private static function attributeGroups(iterable $rows, array $attrFilters, Closure $listQuery): array
    {
        $groups = [];
        foreach ($rows as $row) {
            $attribute = $row['attribute'];
            $selected = $attrFilters[$attribute->id] ?? null;
            $options = [self::option(
                __('front.shop.filter_all'),
                $listQuery(['attr' => array_diff_key($attrFilters, [$attribute->id => true]) ?: null]),
                ! $selected,
            )];
            foreach ($row['values'] as $value) {
                $next = $attrFilters;
                $next[$attribute->id] = ShopCatalog::attrQueryValue($value);
                $options[] = self::option(ShopCatalog::display($value), $listQuery(['attr' => $next]), $selected === $value);
            }
            $groups[] = ['title' => ShopCatalog::display($attribute->name), 'options' => $options, 'children' => []];
        }

        return $groups;
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array{label: string, url: string, active: bool}
     */
    private static function option(mixed $label, array $query, bool $active): array
    {
        return [
            'label' => (string) $label,
            'url' => route('front.cms.products', $query),
            'active' => $active,
        ];
    }
}
