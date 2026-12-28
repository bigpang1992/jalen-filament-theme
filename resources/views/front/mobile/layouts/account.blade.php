@extends('front.mobile.layouts.app')

@php
    $mobileBack ??= route('front.shop.account');
@endphp

@section('content')
<div class="jf-m-page jf-m-account">
    @include('front.mobile.shop.partials-account-nav')
    <header class="jf-m-pagehead"><h1>{{ $title ?? '' }}</h1></header>
    {!! \App\Support\Feedback\FrontFeedbackPage::SLOT !!}
    @yield('account')
</div>
@endsection
