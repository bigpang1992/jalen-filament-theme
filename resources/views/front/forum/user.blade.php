@extends('front.layouts.app')

@section('content')
<div class="jf-container jf-forum-page">
    @include('front.forum.partials.flash')
    <section class="jf-forum-panel jf-forum-profile">
        <span class="jf-forum-avatar jf-forum-avatar--xl" aria-hidden="true">{{ \App\Support\Forum\ForumLayout::initial($user->username) }}</span>
        <div class="jf-forum-profile__info">
            <h1>{{ $user->username }}</h1>
            <p class="jf-forum-meta">
                @if ($group)<span class="jf-forum-tag">{{ $group->t('name', $group->name) }}</span>@endif
                @if ($plan)<span class="jf-forum-tag jf-forum-tag--paid">{{ $plan->t('name', $plan->name) }}</span>@endif
                {{ __('front.forum.joined', ['date' => $joinedAt?->format('Y-m-d')]) }}
            </p>
            @if (filled($user->signature))<p>{{ $user->signature }}</p>@endif
            @includeIf('front.forum.play.user-medals')
            @includeIf('front.forum.social.user-actions')
        </div>
        <dl class="jf-forum-stats">
            <div><dt>{{ __('front.forum.exp') }}</dt><dd>{{ $user->exp }}</dd></div>
            <div><dt>{{ __('front.forum.threads') }}</dt><dd>{{ $user->thread_count }}</dd></div>
            <div><dt>{{ __('front.forum.replies') }}</dt><dd>{{ $user->reply_count }}</dd></div>
        </dl>
    </section>
    <section class="jf-forum-panel">
        <header class="jf-forum-panel__head"><h2>{{ __('front.forum.threads') }}</h2></header>
        @include('front.forum.partials.threads')
    </section>
    <div class="jf-forum-pager">{{ $threads->links() }}</div>
</div>
@endsection
