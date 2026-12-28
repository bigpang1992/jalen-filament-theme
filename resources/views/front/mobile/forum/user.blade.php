@extends('front.mobile.layouts.app')

@php
    $mobileBack = route('front.forum.index');
@endphp

@section('content')
<x-m::page class="jf-m-forum-page">
    <section class="jf-m-card jf-m-forum-profile">
        <div class="jf-m-forum-profile__top">
            <span class="jf-m-avatar jf-m-avatar--lg" aria-hidden="true">{{ \App\Support\Forum\ForumLayout::initial($user->username) }}</span>
            <div class="jf-m-forum-profile__who">
                <h1>{{ $user->username }}</h1>
                <div class="jf-m-forum-tags">
                    @if ($group)<span class="jf-forum-tag">{{ $group->t('name', $group->name) }}</span>@endif
                    @if ($plan)<span class="jf-forum-tag jf-forum-tag--paid">{{ $plan->t('name', $plan->name) }}</span>@endif
                </div>
                <p class="jf-m-muted">{{ __('front.forum.joined', ['date' => $joinedAt?->format('Y-m-d')]) }}</p>
            </div>
        </div>
        @if (filled($user->signature))<p class="jf-m-forum-profile__sign">{{ $user->signature }}</p>@endif
        <dl class="jf-m-forum-stats">
            <div><dt>{{ __('front.forum.exp') }}</dt><dd>{{ $user->exp }}</dd></div>
            <div><dt>{{ __('front.forum.threads') }}</dt><dd>{{ $user->thread_count }}</dd></div>
            <div><dt>{{ __('front.forum.replies') }}</dt><dd>{{ $user->reply_count }}</dd></div>
        </dl>
        @includeIf('front.forum.play.user-medals')
        @includeIf('front.forum.social.user-actions')
    </section>
    <x-m::section :title="__('front.forum.threads')">
        @include('front.mobile.forum.partials.threads')
    </x-m::section>
    {{ $threads->links('front.mobile.pagination') }}
</x-m::page>
@endsection
