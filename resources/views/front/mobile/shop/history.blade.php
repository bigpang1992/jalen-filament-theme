@extends('front.mobile.layouts.account')

@section('account')
@include('front.mobile.shop.member.products', [
    'shelf' => collect($products),
    'shelfEmpty' => __('front.shop.history_empty'),
])
@endsection
