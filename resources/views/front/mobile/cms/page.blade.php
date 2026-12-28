@extends('front.mobile.layouts.app')

@php
    $mobileTitle = $page->t('title');
    $cover = \App\Support\CmsMedia::url($page->cover) ?: ($isAbout ? \App\Support\OfficialPlaceholder::about() : null);
@endphp

@section('content')
@include('front.mobile.cms.partials-banner', [
    'bannerTitle' => $page->t('title'),
    'bannerCrumbs' => [['label' => $page->t('title')]],
    'bannerLead' => $page->t('excerpt'),
])

<x-m::page class="jf-m-cms">
    @if ($corpUi && $isAbout)
        <div class="jf-m-pagehead">
            <p class="jf-m-kicker">{{ __('front.cms.since') }}</p>
            <p class="jf-m-cms-claim">{{ __('front.cms.about_claim') }}</p>
        </div>
    @endif

    @include('front.mobile.cms.partials-stats')

    @if ($cover)
        <img class="jf-m-media" src="{{ $cover }}" alt="" fetchpriority="high" decoding="async">
    @endif

    <x-m::card>
        <x-m::rich-text :html="$page->t('body')" />
    </x-m::card>

    @if ($certs !== [])
        <x-m::section :title="__('front.cms.certs')" :lead="__('front.cms.certs_lead')">
            <x-m::carousel :label="__('front.cms.certs')">
                @foreach ($certs as $cert)
                    <x-m::card class="jf-m-cms-cert">
                        <strong>{{ $cert['code'] }}</strong>
                        <h3>{{ $cert['title'] }}</h3>
                        <p class="jf-m-muted">{{ $cert['note'] }}</p>
                    </x-m::card>
                @endforeach
            </x-m::carousel>
        </x-m::section>
    @endif

    @if ($timeline !== [])
        <x-m::section :title="__('front.cms.timeline')">
            <ol class="jf-m-cms-timeline">
                @foreach ($timeline as $item)
                    <li>
                        <strong>{{ $item['year'] }}</strong>
                        <span>{{ $item['text'] }}</span>
                    </li>
                @endforeach
            </ol>
        </x-m::section>
    @endif

    @if ($isCareers)
        <x-m::section :title="__('front.cms.jobs')">
            @forelse ($jobs as $job)
                <x-m::card>
                    <p class="jf-m-kicker">{{ $job['dept'] }} · {{ $job['type'] }}</p>
                    <h3>{{ $job['title'] }}</h3>
                    <p class="jf-m-muted">{{ $job['note'] }}</p>
                </x-m::card>
            @empty
                <x-m::empty :message="__('front.cms.empty')" />
            @endforelse
        </x-m::section>

        <x-m::section id="apply" :title="__('front.cms.careers_apply')">
            <x-m::card as="div">
                @include('front.mobile.cms.partials-inquiry-form', ['source' => 'careers', 'subjectLabel' => __('front.cms.careers_role')])
            </x-m::card>
        </x-m::section>
    @endif
</x-m::page>
@endsection
