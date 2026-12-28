@extends('front.layouts.app')

@section('content')
<div class="jf-container jf-forum-page">
    @include('front.forum.partials.flash')
    <div class="jf-forum-pagehead">
        <div>
            <h1>{{ $title }}</h1>
            <p class="jf-forum-meta">{{ __('forum_social.online_lead', ['n' => $members->total(), 'minutes' => $minutes]) }}</p>
        </div>
    </div>
    <ul class="jf-forum-social-grid">
        @forelse ($members as $member)
            <li class="jf-forum-panel jf-forum-social-card">
                <span class="jf-forum-avatar jf-forum-social-online" aria-hidden="true">{{ \App\Support\Forum\ForumLayout::initial($member->username) }}</span>
                <div class="jf-forum-social-main">
                    <a class="jf-forum-strong" href="{{ route('front.forum.user', ['id' => $member->customer_id]) }}">{{ $member->username }}</a>
                    <p class="jf-forum-meta">
                        @if ($member->group){{ $member->group->t('name', $member->group->name) }} · @endif{{ $member->last_active_at?->diffForHumans() }}
                    </p>
                </div>
            </li>
        @empty
            <li class="jf-forum-panel jf-forum-empty jf-forum-social-wide">{{ __('forum_social.empty_online') }}</li>
        @endforelse
    </ul>
    <div class="jf-forum-pager">{{ $members->links() }}</div>
</div>
@endsection
