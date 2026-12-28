@php
    use App\Support\Forum\ForumLayout;
    use App\Support\Forum\ForumSettings;

    $sidebarPart = $sidebarPart ?? 'all';
    $discoverIcons = [
        'front.forum.guide' => 'book',
        'front.forum.ranking' => 'star',
        'front.forum.tags' => 'tag',
        'front.forum.medals' => 'check',
        'front.forum.props' => 'spark',
        'front.forum.online' => 'user',
    ];
@endphp
@if ($sidebarPart !== 'community')
    <section class="jf-m-card jf-m-forum-me">
        @if ($profile)
            <div class="jf-m-forum-me__top">
                <span class="jf-m-avatar" aria-hidden="true">{{ ForumLayout::initial($profile->username) }}</span>
                <div class="jf-m-forum-me__who">
                    <a class="jf-m-forum-me__name" href="{{ route('front.forum.user', ['id' => $profile->customer_id]) }}">{{ $profile->username }}</a>
                    <p class="jf-m-muted">
                        {{ $myGroup?->t('name', $myGroup->name) }}
                        @if ($myPlan)<span class="jf-forum-tag jf-forum-tag--paid">{{ $myPlan->t('name', $myPlan->name) }}</span>@endif
                    </p>
                </div>
            </div>
            <dl class="jf-m-forum-stats">
                <div><dt>{{ __('front.forum.exp') }}</dt><dd>{{ $profile->exp }}</dd></div>
                <div><dt>{{ __('front.forum.credits') }}</dt><dd><a class="jf-m-link" href="{{ route('front.forum.my.credits') }}">{{ $profile->credit }}</a></dd></div>
                <div><dt>{{ __('front.forum.threads') }}</dt><dd>{{ $profile->thread_count }}</dd></div>
            </dl>
            <div class="jf-m-forum-pair">
                <x-m::button variant="primary" :href="route('front.forum.create')"><x-m::icon name="plus" size="18" />{{ __('front.forum.new_thread') }}</x-m::button>
                @if (ForumSettings::bool('checkin_enabled'))
                    @if ($profile->hasCheckedInToday())
                        <span class="jf-m-btn" aria-disabled="true"><x-m::icon name="check" size="18" />{{ __('front.forum.checked_in') }}</span>
                    @else
                        <form method="post" action="{{ route('front.forum.checkin') }}">
                            @csrf
                            <x-m::button variant="soft" block>{{ __('front.forum.checkin') }}</x-m::button>
                        </form>
                    @endif
                @endif
            </div>
        @else
            <h2>{{ __('front.forum.join_title') }}</h2>
            <p class="jf-m-muted">{{ __('front.forum.join_lead') }}</p>
            <div class="jf-m-forum-pair">
                <x-m::button variant="primary" :href="route('front.shop.register')">{{ __('front.shop.register') }}</x-m::button>
                <x-m::button :href="route('front.shop.login')">{{ __('front.shop.login') }}</x-m::button>
            </div>
        @endif
    </section>
    @if ($discover !== [])
        <nav class="jf-m-forum-discover" aria-label="{{ __('front.forum.discover') }}">
            @foreach ($discover as $discoverRoute => $discoverLabel)
                <a href="{{ route($discoverRoute) }}"><x-m::icon :name="$discoverIcons[$discoverRoute] ?? 'grid'" /><span>{{ $discoverLabel }}</span></a>
            @endforeach
        </nav>
    @endif
@endif

@if ($sidebarPart !== 'me')
    <details class="jf-m-fold jf-m-forum-community" open>
        <summary>{{ __('front_mobile_forum.community') }}</summary>
        <div class="jf-m-fold__body jf-m-stack">
            @includeIf('front.forum.play.sidebar')
            @includeIf('front.forum.content.sidebar')
            @includeIf('front.forum.social.sidebar')
            @isset($stats)
                <section class="jf-forum-panel">
                    <header class="jf-forum-panel__head"><h2>{{ __('front.forum.community_stats') }}</h2></header>
                    <dl class="jf-m-forum-stats">
                        <div><dt>{{ __('front.forum.threads') }}</dt><dd>{{ $stats['threads'] }}</dd></div>
                        <div><dt>{{ __('front.forum.posts') }}</dt><dd>{{ $stats['posts'] }}</dd></div>
                        <div><dt>{{ __('front.forum.members') }}</dt><dd>{{ $stats['members'] }}</dd></div>
                    </dl>
                </section>
            @endisset
        </div>
    </details>
@endif
