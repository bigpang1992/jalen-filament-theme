@extends('front.layouts.app')

@php
    $title = __('front.about.title');
    $description = __('front.meta.about_description');
@endphp

@section('content')
<section class="jf-page">
    <div class="jf-container jf-prose">
        <h1>{{ __('front.about.h1') }}</h1>
        <p>{!! __('front.about.p1', ['name' => '<strong>'.e($siteName).'</strong>']) !!}</p>
        <p>{{ __('front.about.p2') }}</p>
        <h2>{{ __('front.about.stack_title') }}</h2>
        <ul>
            @foreach (__('front.about.stack') as $item)
                <li>{{ $item }}</li>
            @endforeach
        </ul>
        <p>
            <a class="jf-btn jf-btn--primary" href="{{ route('front.ai') }}">{{ __('front.about.cta_ai') }}</a>
            <a class="jf-btn jf-btn--ghost" href="{{ route('front.docs') }}">{{ __('front.about.cta_docs') }}</a>
        </p>
    </div>
</section>
@endsection
