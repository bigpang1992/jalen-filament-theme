@extends('front.mobile.layouts.app')

@php
    $title = __('front.about.title');
    $description = __('front.meta.about_description');
@endphp

@section('content')
<section class="jf-m-hero" aria-labelledby="jf-about-title">
    <h1 id="jf-about-title">{{ __('front.about.h1') }}</h1>
    <p class="jf-m-lead">{!! __('front.about.p1', ['name' => '<strong>'.e($siteName).'</strong>']) !!}</p>
</section>
<x-m::page>
    <x-m::card as="section">
        <p>{{ __('front.about.p2') }}</p>
        <h2>{{ __('front.about.stack_title') }}</h2>
        <div class="jf-m-chips jf-m-chips--wrap">
            @foreach (__('front.about.stack') as $item)
                <span>{{ $item }}</span>
            @endforeach
        </div>
    </x-m::card>
    <div class="jf-m-stack">
        <x-m::button variant="primary" block :href="route('front.ai')">{{ __('front.about.cta_ai') }}</x-m::button>
        <x-m::button block :href="route('front.docs')">{{ __('front.about.cta_docs') }}</x-m::button>
    </div>
</x-m::page>
@endsection
