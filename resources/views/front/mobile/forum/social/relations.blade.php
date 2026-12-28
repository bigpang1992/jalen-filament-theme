@extends('front.mobile.layouts.account')

@php
    use App\Enums\Forum\ForumRelationTab;
    use App\Support\Forum\ForumLayout;
@endphp

@section('account')
<x-m::chips :label="__('forum_social.relations')" class="jf-m-account-filters">
    @foreach (ForumRelationTab::cases() as $item)
        <a class="{{ $tab === $item ? 'is-active' : '' }}" href="{{ route('front.forum.my.relations', ['tab' => $item->value]) }}" @if ($tab === $item) aria-current="page" @endif>{{ __('forum_social.tab_'.$item->value) }}</a>
    @endforeach
</x-m::chips>
@if ($tab === ForumRelationTab::Feed)
    @include('front.mobile.forum.partials.threads', ['threads' => $threads, 'empty' => __('forum_social.empty_feed')])
    {{ $threads->links('front.mobile.pagination') }}
@else
    @if ($rows->isEmpty())
        <x-m::empty :message="__('forum_social.empty_relations')" />
    @else
        <ul class="jf-m-list">
            @foreach ($rows as $row)
                @php
                    $peer = $row->peer;
                    $peerId = (int) $peer?->customer_id;
                @endphp
                @continue(! $peer)
                <li class="jf-m-account-person">
                    <span class="jf-m-avatar" aria-hidden="true">{{ ForumLayout::initial($peer->username) }}</span>
                    <div class="jf-m-account-person__body">
                        <div class="jf-m-account-person__name">
                            @if ($peer->isBanned())
                                <span class="jf-m-account-entry__title">{{ $peer->username }}</span>
                            @else
                                <a class="jf-m-account-entry__title" href="{{ route('front.forum.user', ['id' => $peerId]) }}">{{ $peer->username }}</a>
                            @endif
                            @if ($peer->group)<x-m::badge>{{ $peer->group->t('name', $peer->group->name) }}</x-m::badge>@endif
                        </div>
                        @if (filled($peer->signature))<p class="jf-m-muted">{{ $peer->signature }}</p>@endif
                        <div class="jf-m-account-person__ops">
                            @if ($tab === ForumRelationTab::Blocked)
                                @include('front.forum.social.action-form', ['action' => 'unblock', 'target' => $peerId])
                            @else
                                @if (in_array($peerId, $followed, true))
                                    @include('front.forum.social.action-form', ['action' => 'unfollow', 'target' => $peerId])
                                @elseif (! $peer->isBanned())
                                    @include('front.forum.social.action-form', ['action' => 'follow', 'target' => $peerId])
                                @endif
                                @if (! $peer->isBanned() && \App\Support\Forum\Social\ForumMessagePolicy::enabled())
                                    <x-m::button size="sm" :href="route('front.forum.my.messages.show', ['id' => $peerId])"><x-m::icon name="chat" size="16" />{{ __('forum_social.message') }}</x-m::button>
                                @endif
                            @endif
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
    {{ $rows->links('front.mobile.pagination') }}
@endif
@endsection
