@extends('front.layouts.app')

@php
    $title = $template['title'] ?? __('front.home.title');
    $description = $template['summary'] ?? __('front.meta.home_description');
    $live = \App\Support\FrontSkin::liveTemplate($template, ['brand' => $siteName]);
@endphp

@push('head')
    <link rel="stylesheet" href="{{ asset('css/front-templates.css') }}">
    <link rel="stylesheet" href="{{ asset('css/front-site.css') }}">
@endpush

@section('content')
@include('front.cms.partials-flash')
<div class="jf-container jf-skin-live">
    @include('front.templates.previews.shell', [
        'template' => $live,
        'siteName' => $siteName,
        'live' => true,
    ])
</div>
@endsection
