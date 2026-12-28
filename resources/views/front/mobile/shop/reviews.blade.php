@extends('front.mobile.layouts.app')

@php
    use App\Support\ShopCatalog;
    $mobileBack = route('front.shop.account');
@endphp

@section('content')
<div class="jf-m-page jf-m-account">
    @include('front.mobile.shop.partials-account-nav')
    <header class="jf-m-pagehead"><h1>{{ __('front.shop.reviews_pending') }}</h1></header>
    {!! \App\Support\Feedback\FrontFeedbackPage::SLOT !!}

    @forelse ($pending as $row)
        <details class="jf-m-fold" @if ($loop->first) open @endif>
            <summary>
                <span class="jf-m-account-reviewhead">
                    <span>{{ ShopCatalog::productName($row['item']->product?->slug ?? '', $row['item']->product_name) }}</span>
                    <small class="jf-m-muted" dir="ltr">{{ $row['order']->number }}</small>
                </span>
            </summary>
            <div class="jf-m-fold__body">
                <form method="post" action="{{ route('front.shop.order.review', ['number' => $row['order']->number]) }}" class="jf-m-form">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $row['item']->product_id }}">
                    <fieldset class="jf-m-fieldset">
                        <legend>{{ __('front.shop.rating') }}</legend>
                        <div class="jf-m-account-rating">
                            @for ($i = 5; $i >= 1; $i--)
                                <label><input type="radio" name="rating" value="{{ $i }}" @checked($i === 5)><span>{{ $i }}</span></label>
                            @endfor
                        </div>
                    </fieldset>
                    <x-m::field :label="__('front.shop.review')">
                        <textarea name="content" rows="3" required maxlength="400"></textarea>
                    </x-m::field>
                    <x-m::button variant="primary" block>{{ __('front.shop.review') }}</x-m::button>
                </form>
            </div>
        </details>
    @empty
        <x-m::empty :message="__('front.shop.reviews_empty')" />
    @endforelse

    <x-m::section :title="__('front.shop.reviews_done')">
        @forelse ($done as $review)
            <x-m::card>
                <p class="jf-m-account-stars" aria-label="{{ __('front.shop.rating') }} {{ (int) ($review->rating ?: 5) }}">{{ str_repeat('★', (int) ($review->rating ?: 5)) }}</p>
                <p>{{ ShopCatalog::display($review->content) }}</p>
            </x-m::card>
        @empty
            <p class="jf-m-muted">{{ __('front.shop.reviews_empty') }}</p>
        @endforelse
    </x-m::section>
</div>
@endsection
