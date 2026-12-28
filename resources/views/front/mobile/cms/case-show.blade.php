@extends('front.mobile.layouts.app')

@php
    $mobileBack = route('front.cms.cases');
    $mobileTitle = $case->t('title');
@endphp

@section('content')
@include('front.mobile.cms.partials-banner', [
    'bannerTitle' => $case->t('title'),
    'bannerKicker' => $case->t('client') ?: __('front.cms.cases'),
    'bannerCrumbs' => [
        ['label' => __('front.cms.cases'), 'url' => route('front.cms.cases')],
        ['label' => $case->t('title')],
    ],
])

<x-m::page class="jf-m-cms">
    @if ($cover = \App\Support\CmsMedia::url($case->cover))
        <img class="jf-m-media" src="{{ $cover }}" alt="" fetchpriority="high" decoding="async">
    @endif
    <x-m::card>
        <x-m::rich-text :html="$case->t('body')" />
    </x-m::card>
    <x-m::button block :href="route('front.cms.cases')">{{ __('front.cms.back_cases') }}</x-m::button>
</x-m::page>
@endsection
