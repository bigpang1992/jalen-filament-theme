@extends('front.mobile.layouts.account')

@php
    $mobileBack = route('front.forum.my.messages');
    $mobileChrome = 'focus';
@endphp

@section('account')
<div class="jf-m-account-chatbar">
    <a class="jf-m-link jf-m-account-tap" href="{{ route('front.forum.my.messages') }}"><x-m::icon name="back" size="16" />{{ __('forum_social.back_to_inbox') }}</a>
    @if (! $peer->isBanned() || $member)
        <x-m::sheet :label="__('front_mobile.more')" icon="menu">
            <div class="jf-m-stack">
                @unless ($peer->isBanned())
                    <x-m::button block :href="route('front.forum.user', ['id' => $peerId])"><x-m::icon name="user" size="18" />{{ __('forum_social.view_profile') }}</x-m::button>
                @endunless
                @if ($member)
                    <form method="post" action="{{ route('front.forum.my.messages.hide', ['id' => $peerId]) }}">
                        @csrf
                        <x-m::button block>{{ __('forum_social.hide') }}</x-m::button>
                    </form>
                    <form method="post" action="{{ route('front.forum.my.messages.clear', ['id' => $peerId]) }}" data-forum-confirm="{{ __('forum_social.confirm_clear') }}">
                        @csrf
                        <x-m::button variant="danger" block>{{ __('forum_social.clear') }}</x-m::button>
                    </form>
                @endif
            </div>
        </x-m::sheet>
    @endif
</div>

@if ($messages && $messages->hasPages())
    {{ $messages->links('front.mobile.pagination') }}
@endif

<ol class="jf-m-account-chat">
    @forelse ($messages ? $messages->getCollection()->reverse() : [] as $message)
        @include('front.mobile.forum.my.parts.message', ['message' => $message])
    @empty
        <li class="jf-m-empty">{{ __('forum_social.no_messages') }}</li>
    @endforelse
</ol>

@if ($denial)
    <div class="jf-feedback jf-m-account-denial">@include('front.partials.alert', ['type' => 'warning', 'message' => $denial])</div>
@endif
@endsection

@unless ($denial)
    @section('mobile_actions')
        <form class="jf-m-account-compose" method="post" action="{{ route('front.forum.my.messages.send', ['id' => $peerId]) }}">
            @csrf
            <label class="jf-m-account-compose__field">
                <span class="jf-skip">{{ __('forum_social.write_message') }}</span>
                <textarea name="body" rows="2" maxlength="{{ \App\Support\Forum\Social\ForumMessaging::MAX_LENGTH }}" required placeholder="{{ __('forum_social.write_message') }}">{{ old('body') }}</textarea>
            </label>
            <x-m::button variant="primary">{{ __('forum_social.send') }}</x-m::button>
        </form>
    @endsection
@endunless
