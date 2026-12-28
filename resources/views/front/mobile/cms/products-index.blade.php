@extends('front.mobile.layouts.app')

@section('content')
@include('front.mobile.cms.partials-banner', [
    'bannerTitle' => $corpUi ? ($category?->t('title') ?: __('front.cms.products')) : __('front.cms.products'),
    'bannerCrumbs' => $bannerCrumbs,
    'bannerLead' => $category?->t('excerpt') ?: __('front.cms.products_lead'),
])

<x-m::page class="jf-m-cms">
    @if ($categories->isNotEmpty())
        <x-m::chips :label="__('front.cms.category')">
            <a class="{{ $category ? '' : 'is-active' }}" href="{{ route('front.cms.products') }}" @if (! $category) aria-current="page" @endif>{{ __('front.cms.all_categories') }}</a>
            @foreach ($categories as $item)
                @php $active = $category && $category->id === $item->id; @endphp
                <a class="{{ $active ? 'is-active' : '' }}" href="{{ route('front.cms.products', ['category' => $item->slug]) }}" @if ($active) aria-current="page" @endif>{{ $item->t('title') }}</a>
            @endforeach
        </x-m::chips>
    @endif

    @if ($products->isEmpty())
        <x-m::empty :message="__('front.cms.empty')" />
    @else
        <div class="jf-m-grid">
            @foreach ($products as $product)
                @include('front.mobile.cms.partials-product', ['cardProduct' => $product, 'cardHeading' => 'h2', 'showCategory' => true, 'showMore' => true])
            @endforeach
        </div>
    @endif
    {{ $products->links('front.mobile.pagination') }}
</x-m::page>
@endsection
