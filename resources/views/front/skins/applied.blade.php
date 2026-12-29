@extends('front.layouts.app')

@section('content')
@include('front.cms.partials-flash', ['feedbackWide' => true])
@php
    $isMeridian = ($live['slug'] ?? '') === 'nonprofit-hope';
@endphp
<div class="{{ $isMeridian ? 'jf-skin-live jf-skin-live--full' : 'jf-container jf-skin-live' }}">
    @include('front.templates.previews.shell', [
        'template' => $live,
        'siteName' => $siteName,
        'live' => true,
    ])
</div>
@endsection
