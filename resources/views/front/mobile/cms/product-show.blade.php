@extends('front.mobile.layouts.app')

@php
    $mobileBack = route('front.cms.products');
    $mobileTitle = $product->t('title');
    $images = [\App\Support\OfficialPlaceholder::productCover($product->cover, $product->category?->slug, $product->slug)];
    foreach ($gallery as $path) {
        if ($url = \App\Support\CmsMedia::url(is_string($path) ? $path : null)) {
            $images[] = $url;
        }
    }
    $specs = $product->specLines();
@endphp

@section('content')
@include('front.mobile.cms.partials-banner', [
    'bannerTitle' => $product->t('title'),
    'bannerKicker' => $product->category?->t('title') ?: __('front.cms.products'),
    'bannerLead' => $product->t('excerpt'),
    'bannerCrumbs' => array_values(array_filter([
        ['label' => __('front.cms.products'), 'url' => route('front.cms.products')],
        $product->category ? ['label' => $product->category->t('title'), 'url' => route('front.cms.products', ['category' => $product->category->slug])] : null,
        ['label' => $product->t('title')],
    ])),
])

<x-m::page class="jf-m-cms">
    @if (count($images) > 1)
        <x-m::carousel class="jf-m-carousel--full jf-m-cms-gallery" :label="__('front_mobile_content.gallery')">
            @foreach ($images as $image)
                <img class="jf-m-media" src="{{ $image }}" alt="" @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif decoding="async">
            @endforeach
        </x-m::carousel>
    @else
        <img class="jf-m-media" src="{{ $images[0] }}" alt="" fetchpriority="high" decoding="async">
    @endif

    @if ($specs !== [])
        <x-m::card as="section">
            <h2>{{ __('front.cms.specs') }}</h2>
            <ul class="jf-m-cms-specs">
                @foreach ($specs as $line)
                    <li><x-m::icon name="check" size="16" /><span>{{ $line }}</span></li>
                @endforeach
            </ul>
        </x-m::card>
    @endif

    <x-m::card>
        <x-m::rich-text :html="$product->t('body')" />
    </x-m::card>

    @if ($related->isNotEmpty())
        <x-m::section :title="__('front.cms.related_products')">
            <x-m::carousel class="jf-m-carousel--half" :label="__('front.cms.related_products')">
                @foreach ($related as $item)
                    @include('front.mobile.cms.partials-product', [
                        'cardProduct' => $item,
                        'cardCategory' => $product->category_id ? $product->category : null,
                    ])
                @endforeach
            </x-m::carousel>
        </x-m::section>
    @endif
</x-m::page>
@endsection

@section('mobile_actions')
    <x-m::button :href="route('front.cms.products')">{{ __('front.cms.back_products') }}</x-m::button>
    <x-m::button variant="primary" :href="route('front.cms.contact', ['subject' => $product->t('title')])">{{ __('front.cms.inquire') }}</x-m::button>
@endsection
