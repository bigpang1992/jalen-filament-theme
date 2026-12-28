@extends('front.mobile.layouts.app')

@section('content')
@include('front.mobile.cms.partials-banner', [
    'bannerTitle' => __('front.cms.contact'),
    'bannerCrumbs' => [['label' => __('front.cms.contact')]],
    'bannerLead' => __('front.cms.contact_lead'),
])

<x-m::page class="jf-m-cms">
    @if ($corpUi)
        <p class="jf-m-cms-claim">{{ $siteName }}</p>
    @endif

    @include('front.mobile.cms.partials-contact-info', ['full' => true])

    @if (filled($site->contact_note))
        <p class="jf-m-cms-note"><x-m::icon name="info" size="18" /><span>{{ $contactNote }}</span></p>
    @endif

    <x-m::section :title="__('front_mobile_content.leave_message')">
        <x-m::card as="div">
            @include('front.mobile.cms.partials-inquiry-form', ['subjectValue' => $prefillSubject ?? ''])
        </x-m::card>
    </x-m::section>

    @if ($links->isNotEmpty())
        <x-m::section :title="__('front.cms.links')">
            <x-m::chips wrap :label="__('front.cms.links')">
                @foreach ($links as $link)
                    <a href="{{ $link->url }}" rel="noopener noreferrer" target="_blank">{{ $link->t('title') }}</a>
                @endforeach
            </x-m::chips>
        </x-m::section>
    @endif
</x-m::page>
@endsection
