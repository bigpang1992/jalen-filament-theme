@extends('front.layouts.app')

@php
    $title = __('front.shop.review');
    $description = __('front.shop.review');
@endphp

@section('content')
@include('front.shop.partials-flash')
<div class="jf-container jf-mall-account">
    @include('front.shop.partials-account-nav')
    <section class="jf-mall-page">
        <div class="jf-mall-pagehead">
            <h1>{{ __('front.shop.reviews_pending') }}</h1>
        </div>
        @forelse ($pending as $row)
            <form method="post" action="{{ route('front.shop.order.review', ['number' => $row['order']->number]) }}" class="jf-mall-form jf-mall-review">
                @csrf
                <input type="hidden" name="product_id" value="{{ $row['item']->product_id }}">
                <p>{{ \App\Support\ShopCatalog::productName($row['item']->product?->slug ?? '', $row['item']->product_name) }} · {{ $row['order']->number }}</p>
                <label>{{ __('front.shop.rating') }}
                    <select name="rating">
                        @for ($i = 5; $i >= 1; $i--)
                            <option value="{{ $i }}">{{ $i }}</option>
                        @endfor
                    </select>
                </label>
                <label>{{ __('front.shop.review') }}<textarea name="content" rows="2" required maxlength="400"></textarea></label>
                <button class="jf-mall-btn" type="submit">{{ __('front.shop.review') }}</button>
            </form>
        @empty
            <div class="jf-mall-empty">
                <p>{{ __('front.shop.reviews_empty') }}</p>
            </div>
        @endforelse
        <h2>{{ __('front.shop.reviews_done') }}</h2>
        @forelse ($done as $review)
            <article class="jf-mall-review">
                <p>{{ str_repeat('★', (int) ($review->rating ?: 5)) }}</p>
                <p>{{ \App\Support\ShopCatalog::display($review->content) }}</p>
            </article>
        @empty
            <p class="jf-mall-muted">{{ __('front.shop.reviews_empty') }}</p>
        @endforelse
    </section>
</div>
@endsection
