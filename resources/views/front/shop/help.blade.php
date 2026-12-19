@extends('front.layouts.app')

@php
    $title = __('front.shop.help');
    $description = __('front.shop.help_lead');
@endphp

@section('content')
<section class="jf-container jf-mall-page">
    <h1>{{ __('front.shop.help') }}</h1>
    <p>{{ __('front.shop.help_lead') }}</p>
    <h2>{{ __('front.shop.help_buy') }}</h2>
    <p>{{ __('front.shop.help_buy_text') }}</p>
    <h2>{{ __('front.shop.help_pay') }}</h2>
    <p>{{ __('front.shop.help_pay_text') }}</p>
    <h2>{{ __('front.shop.help_order') }}</h2>
    <p>{{ __('front.shop.help_order_text') }}</p>
    <h2>{{ __('front.shop.help_member') }}</h2>
    <p>{{ __('front.shop.help_member_text') }}</p>
    <h2>{{ __('front.shop.help_after') }}</h2>
    <p>{{ __('front.shop.help_after_text') }}</p>
</section>
@endsection
