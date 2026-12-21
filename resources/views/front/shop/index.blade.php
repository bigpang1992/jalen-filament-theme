@extends('front.layouts.app')

@php
    $title = $category
        ? \App\Support\ShopCatalog::categoryName($category->slug, $category->name)
        : __('front.shop.all_products');
    $description = __('front.shop.home_lead');
    $attrFilters = $attrFilters ?? [];
    $attrQuery = [];
    foreach ($attrFilters as $attrId => $attrValue) {
        $attrQuery[$attrId] = \App\Support\ShopCatalog::attrQueryValue((string) $attrValue);
    }
    $filter = array_filter([
        'category' => $category?->slug,
        'brand' => $brand?->slug,
        'attr' => $attrQuery ?: null,
    ]);
    $listQuery = static function (array $overrides = []) use ($filter, $sort): array {
        $query = $filter;
        if (($sort ?? '') !== '') {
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
    $subs = collect();
    if ($category) {
        $subs = $category->parent_id
            ? ($categories->firstWhere('id', $category->parent_id)?->children ?? $category->children)
            : $category->children;
    }
@endphp

@section('content')
@include('front.shop.partials-flash')
<div class="jf-container jf-mall-listing">
    <aside class="jf-mall-filter" aria-label="{{ __('front.cms.category') }}">
        <h2>{{ __('front.cms.category') }}</h2>
        <a class="{{ $category ? '' : 'is-active' }}" href="{{ route('front.cms.products') }}">{{ __('front.cms.all_categories') }}</a>
        @foreach ($categories as $item)
            <a class="{{ $category && ($category->id === $item->id || (int) $category->parent_id === (int) $item->id) ? 'is-active' : '' }}" href="{{ route('front.cms.products', $listQuery(['category' => $item->slug])) }}">
                {{ \App\Support\ShopCatalog::categoryName($item->slug, $item->name) }}
            </a>
            @if ($item->children->isNotEmpty())
                <div class="jf-mall-filter__sub">
                    @foreach ($item->children as $child)
                        <a class="{{ $category && $category->id === $child->id ? 'is-active' : '' }}" href="{{ route('front.cms.products', $listQuery(['category' => $child->slug])) }}">
                            {{ \App\Support\ShopCatalog::categoryName($child->slug, $child->name) }}
                        </a>
                    @endforeach
                </div>
            @endif
        @endforeach
        @if ($subs->isNotEmpty() && $category?->parent_id)
            <h2>{{ __('front.shop.all_categories') }}</h2>
            @foreach ($subs as $child)
                <a class="{{ $category && $category->id === $child->id ? 'is-active' : '' }}" href="{{ route('front.cms.products', $listQuery(['category' => $child->slug])) }}">
                    {{ \App\Support\ShopCatalog::categoryName($child->slug, $child->name) }}
                </a>
            @endforeach
        @endif
        @if (! empty($brands) && $brands->isNotEmpty())
            <h2>{{ __('front.shop.brand') }}</h2>
            <a class="{{ empty($brand) ? 'is-active' : '' }}" href="{{ route('front.cms.products', $listQuery(['brand' => null])) }}">{{ __('front.shop.all_brands') }}</a>
            @foreach ($brands as $item)
                <a class="{{ ! empty($brand) && $brand->id === $item->id ? 'is-active' : '' }}" href="{{ route('front.cms.products', $listQuery(['brand' => $item->slug])) }}">{{ \App\Support\ShopCatalog::brandName($item->slug, $item->name) }}</a>
            @endforeach
        @endif
        @foreach (($filterAttributes ?? collect()) as $row)
            @php
                $attribute = $row['attribute'];
                $selected = $attrFilters[$attribute->id] ?? null;
            @endphp
            <h2>{{ \App\Support\ShopCatalog::display($attribute->name) }}</h2>
            <a class="{{ $selected ? '' : 'is-active' }}" href="{{ route('front.cms.products', $listQuery(['attr' => array_diff_key($attrFilters, [$attribute->id => true]) ?: null])) }}">{{ __('front.shop.filter_all') }}</a>
            @foreach ($row['values'] as $value)
                @php
                    $next = $attrFilters;
                    $next[$attribute->id] = \App\Support\ShopCatalog::attrQueryValue($value);
                @endphp
                <a class="{{ $selected === $value ? 'is-active' : '' }}" href="{{ route('front.cms.products', $listQuery(['attr' => $next])) }}">{{ \App\Support\ShopCatalog::display($value) }}</a>
            @endforeach
        @endforeach
    </aside>
    <section class="jf-mall-page">
        <div class="jf-mall-pagehead">
            <h1>{{ $title }}</h1>
        </div>
        @if ($category && filled($category->description) && $category->description !== $category->name)
            <div class="jf-mall-body">{!! \App\Support\ShopCatalog::display($category->description) !!}</div>
        @endif
        <div class="jf-mall-toolbar">
            <nav class="jf-mall-sort" aria-label="{{ __('front.shop.sort') }}">
                <a class="{{ ($sort ?? '') === '' ? 'is-active' : '' }}" href="{{ route('front.cms.products', $listQuery(['sort' => null])) }}">{{ __('front.shop.sort_default') }}</a>
                <a class="{{ ($sort ?? '') === 'hot' ? 'is-active' : '' }}" href="{{ route('front.cms.products', $listQuery(['sort' => 'hot'])) }}">{{ __('front.shop.hot') }}</a>
                <a class="{{ ($sort ?? '') === 'new' ? 'is-active' : '' }}" href="{{ route('front.cms.products', $listQuery(['sort' => 'new'])) }}">{{ __('front.shop.newest') }}</a>
                <a class="{{ ($sort ?? '') === 'pick' ? 'is-active' : '' }}" href="{{ route('front.cms.products', $listQuery(['sort' => 'pick'])) }}">{{ __('front.shop.pick') }}</a>
                <a class="{{ ($sort ?? '') === 'price_asc' ? 'is-active' : '' }}" href="{{ route('front.cms.products', $listQuery(['sort' => 'price_asc'])) }}">{{ __('front.shop.sort_price_asc') }}</a>
                <a class="{{ ($sort ?? '') === 'price_desc' ? 'is-active' : '' }}" href="{{ route('front.cms.products', $listQuery(['sort' => 'price_desc'])) }}">{{ __('front.shop.sort_price_desc') }}</a>
                <a class="{{ ($sort ?? '') === 'name_asc' ? 'is-active' : '' }}" href="{{ route('front.cms.products', $listQuery(['sort' => 'name_asc'])) }}">{{ __('front.shop.sort_name_asc') }}</a>
                <a class="{{ ($sort ?? '') === 'name_desc' ? 'is-active' : '' }}" href="{{ route('front.cms.products', $listQuery(['sort' => 'name_desc'])) }}">{{ __('front.shop.sort_name_desc') }}</a>
                <a class="{{ ($sort ?? '') === 'sales_asc' ? 'is-active' : '' }}" href="{{ route('front.cms.products', $listQuery(['sort' => 'sales_asc'])) }}">{{ __('front.shop.sort_sales_asc') }}</a>
            </nav>
        </div>
        <div class="jf-mall-grid">
            @forelse ($products as $product)
                @include('front.shop.partials-card', ['product' => $product])
            @empty
                <div class="jf-mall-empty">
                    <p>{{ __('front.shop.empty') }}</p>
                </div>
            @endforelse
        </div>
        <div class="jf-site-pager">{{ $products->links() }}</div>
    </section>
</div>
@endsection
