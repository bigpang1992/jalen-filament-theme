@php
    use App\Support\Forum\ForumLayout;
    use App\Support\Forum\ForumSettings;
@endphp
<section class="jf-forum-panel jf-forum-me">
    @if ($profile)
        <div class="jf-forum-me__top">
            <span class="jf-forum-avatar jf-forum-avatar--lg" aria-hidden="true">{{ ForumLayout::initial($profile->username) }}</span>
            <div>
                <a class="jf-forum-me__name" href="{{ route('front.forum.user', ['id' => $profile->customer_id]) }}">{{ $profile->username }}</a>
                <p class="jf-forum-meta">
                    {{ $myGroup?->t('name', $myGroup->name) }}
                    @if ($myPlan)<span class="jf-forum-tag jf-forum-tag--paid">{{ $myPlan->t('name', $myPlan->name) }}</span>@endif
                </p>
            </div>
        </div>
        <dl class="jf-forum-stats">
            <div><dt>{{ __('front.forum.exp') }}</dt><dd>{{ $profile->exp }}</dd></div>
            <div><dt>{{ __('front.forum.credits') }}</dt><dd><a href="{{ route('front.forum.my.credits') }}">{{ $profile->credit }}</a></dd></div>
            <div><dt>{{ __('front.forum.threads') }}</dt><dd>{{ $profile->thread_count }}</dd></div>
        </dl>
        <div class="jf-forum-actions">
            <a class="jf-forum-btn" href="{{ route('front.forum.create') }}">{{ __('front.forum.new_thread') }}</a>
            @if (ForumSettings::bool('checkin_enabled'))
                @if ($profile->hasCheckedInToday())
                    <span class="jf-forum-btn jf-forum-btn--ghost is-disabled">{{ __('front.forum.checked_in') }}</span>
                @else
                    <form method="post" action="{{ route('front.forum.checkin') }}">
                        @csrf
                        <button class="jf-forum-btn jf-forum-btn--ghost" type="submit">{{ __('front.forum.checkin') }}</button>
                    </form>
                @endif
            @endif
        </div>
    @else
        <h2>{{ __('front.forum.join_title') }}</h2>
        <p class="jf-forum-meta">{{ __('front.forum.join_lead') }}</p>
        <div class="jf-forum-actions">
            <a class="jf-forum-btn" href="{{ route('front.shop.register') }}">{{ __('front.shop.register') }}</a>
            <a class="jf-forum-btn jf-forum-btn--ghost" href="{{ route('front.shop.login') }}">{{ __('front.shop.login') }}</a>
        </div>
    @endif
</section>
@if ($discover !== [])
    <nav class="jf-forum-panel jf-forum-discover" aria-label="{{ __('front.forum.discover') }}">
        @foreach ($discover as $discoverRoute => $discoverLabel)
            <a href="{{ route($discoverRoute) }}">{{ $discoverLabel }}</a>
        @endforeach
    </nav>
@endif
@includeIf('front.forum.play.sidebar')
@includeIf('front.forum.content.sidebar')
@includeIf('front.forum.social.sidebar')
@isset($stats)
    <section class="jf-forum-panel">
        <header class="jf-forum-panel__head"><h2>{{ __('front.forum.community_stats') }}</h2></header>
        <dl class="jf-forum-stats">
            <div><dt>{{ __('front.forum.threads') }}</dt><dd>{{ $stats['threads'] }}</dd></div>
            <div><dt>{{ __('front.forum.posts') }}</dt><dd>{{ $stats['posts'] }}</dd></div>
            <div><dt>{{ __('front.forum.members') }}</dt><dd>{{ $stats['members'] }}</dd></div>
        </dl>
    </section>
@endisset
