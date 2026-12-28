@extends('front.mobile.layouts.account')

@section('account')
@include('front.mobile.shop.member.products', [
    'shelf' => $favorites->pluck('product')->filter()->values(),
    'shelfEmpty' => __('front.shop.favorites_empty'),
])
@endsection
