@extends('front.layouts.app')

@php
    $title = __('front.shop.brands');
    $description = __('front.shop.brands');
@endphp

@section('content')
<section class="jf-container jf-mall-page">
    <div class="jf-mall-pagehead">
        <h1>{{ __('front.shop.brands') }}</h1>
    </div>
    @if ($groups->isNotEmpty())
        <nav class="jf-mall-letters" aria-label="{{ __('front.shop.brands') }}">
            @foreach ($groups as $letter => $items)
                <a href="#brand-{{ $letter === '#' ? 'other' : $letter }}">{{ $letter }}</a>
            @endforeach
        </nav>
        @foreach ($groups as $letter => $items)
            <section class="jf-mall-brand-group" id="brand-{{ $letter === '#' ? 'other' : $letter }}">
                <h2>{{ $letter }}</h2>
                <ul>
                    @foreach ($items as $brand)
                        <li>
                            <a href="{{ route('front.shop.brand', ['slug' => $brand->slug]) }}">
                                @if ($logo = \App\Support\ShopPlaceholder::brand($brand->slug))
                                    <img src="{{ $logo }}" alt="" loading="lazy" decoding="async">
                                @endif
                                {{ \App\Support\ShopCatalog::brandName($brand->slug, $brand->name) }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach
    @else
        <div class="jf-mall-empty"><p>{{ __('front.shop.empty') }}</p></div>
    @endif
</section>
@endsection
