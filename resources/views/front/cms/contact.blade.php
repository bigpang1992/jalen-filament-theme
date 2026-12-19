@extends('front.layouts.app')

@php
    $title = __('front.cms.contact');
    $description = __('front.cms.contact_lead');
    $corpUi = \App\Support\FrontSkin::usesCorpUi();
@endphp

@push('head')
    <link rel="stylesheet" href="{{ asset('css/front-site.css') }}">
    @if ($corpUi)
        <link rel="stylesheet" href="{{ asset('css/front-corp.css') }}">
    @endif
@endpush

@section('content')
@include('front.cms.partials-banner', [
    'bannerTitle' => __('front.cms.contact'),
    'bannerCrumbs' => [['label' => __('front.cms.contact')]],
])
<section class="jf-container jf-site-contact">
    @include('front.cms.partials-flash')
    @unless ($corpUi)
        <h1>{{ __('front.cms.contact') }}</h1>
    @endunless
    @if ($corpUi)
        <p class="jf-corp-claim">{{ $siteName }}</p>
    @endif
    <p class="jf-site-lead">{{ __('front.cms.contact_lead') }}</p>

    <div class="jf-site-contact__grid">
        <div class="jf-site-contact__info">
            @if (filled($site->phone))
                <p><strong>{{ __('front.cms.phone') }}</strong> {{ $site->phone }}</p>
            @endif
            @if (filled($site->email))
                <p><strong>{{ __('front.cms.email') }}</strong> {{ $site->email }}</p>
            @endif
            @if (filled($profile->wechat))
                <p><strong>{{ __('front.cms.wechat') }}</strong> {{ $profile->wechat }}</p>
            @endif
            @if (filled($profile->t('address')))
                <p><strong>{{ __('front.cms.address') }}</strong> {{ $profile->t('address') }}</p>
            @endif
            @if (filled($profile->t('hours')))
                <p><strong>{{ __('front.cms.hours') }}</strong> {{ $profile->t('hours') }}</p>
            @endif
            @if (filled($site->contact_note))
                @php
                    $contactNote = $site->contact_note;
                    if (app()->getLocale() !== 'zh_CN') {
                        $contactNote = match ($contactNote) {
                            '工作日 9:00–18:00 回复留言。' => __('front.cms.contact_note_default'),
                            '工作日接待来访与书面咨询，留言后我们会尽快回复。' => __('front.cms.contact_note_corp'),
                            default => $contactNote,
                        };
                    }
                @endphp
                <p>{{ $contactNote }}</p>
            @endif
            @if ($links->isNotEmpty())
                <p><strong>{{ __('front.cms.links') }}</strong></p>
                <ul>
                    @foreach ($links as $link)
                        <li><a href="{{ $link->url }}" rel="noopener noreferrer" target="_blank">{{ $link->t('title') }}</a></li>
                    @endforeach
                </ul>
            @endif
        </div>

        <form class="jf-site-form" method="post" action="{{ route('front.cms.contact.submit') }}">
            @csrf
            <label>{{ __('front.cms.name') }}
                <input type="text" name="name" value="{{ old('name') }}" required maxlength="80">
            </label>
            <label>{{ __('front.cms.phone') }}
                <input type="text" name="phone" value="{{ old('phone') }}" maxlength="40">
            </label>
            <label>{{ __('front.cms.email') }}
                <input type="email" name="email" value="{{ old('email') }}" maxlength="120">
            </label>
            <label>{{ __('front.cms.subject') }}
                <input type="text" name="subject" value="{{ old('subject', $prefillSubject ?? '') }}" maxlength="160">
            </label>
            <label>{{ __('front.cms.message') }}
                <textarea name="message" rows="5" required maxlength="4000">{{ old('message') }}</textarea>
            </label>
            @if ($errors->any())
                <p class="jf-site-error">{{ $errors->first() }}</p>
            @endif
            <button class="jf-btn jf-btn--primary" type="submit">{{ __('front.cms.submit') }}</button>
        </form>
    </div>
</section>
@endsection
