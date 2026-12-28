@extends('front.mobile.layouts.app')

@section('content')
@include('front.mobile.cms.partials-banner', [
    'bannerTitle' => __('front.cms.cases'),
    'bannerCrumbs' => [['label' => __('front.cms.cases')]],
    'bannerLead' => __('front.cms.cases_lead'),
])

<x-m::page class="jf-m-cms">
    @forelse ($cases as $case)
        <a class="jf-m-cms-case" href="{{ route('front.cms.cases.show', ['slug' => $case->slug]) }}">
            @if ($cover = \App\Support\CmsMedia::url($case->cover))
                <img src="{{ $cover }}" alt="" loading="lazy" decoding="async">
            @endif
            <div>
                <h2>{{ $case->t('title') }}</h2>
                <p class="jf-m-cms-clamp">{{ $case->t('excerpt') }}</p>
            </div>
        </a>
    @empty
        <x-m::empty :message="__('front.cms.empty')" />
    @endforelse
    {{ $cases->links('front.mobile.pagination') }}
</x-m::page>
@endsection
