@extends('front.mobile.layouts.app')

@php
    $title = __('front.shop.news');
    $description = __('front.shop.news');
@endphp

@section('content')
<x-m::page :title="$title">
    @if ($articles->isEmpty())
        <x-m::empty :message="__('front.shop.empty')" />
    @else
        <div class="jf-m-list">
            @foreach ($articles as $article)
                @include('front.mobile.shop.browse.article-item', ['routeName' => 'front.cms.news.show'])
            @endforeach
        </div>
    @endif
    {{ $articles->links('front.mobile.pagination') }}
</x-m::page>
@endsection
