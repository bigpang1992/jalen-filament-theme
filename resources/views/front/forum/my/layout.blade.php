@extends('front.layouts.app')

@section('content')
<div class="jf-container jf-mall-account">
    @include('front.shop.partials-account-nav')
    <section class="jf-mall-page jf-forum-account">
        <div class="jf-mall-pagehead"><h1>{{ $title }}</h1></div>
        @include('front.forum.partials.flash')
        @yield('account')
    </section>
</div>
@endsection
