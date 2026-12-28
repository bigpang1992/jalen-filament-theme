@extends('front.layouts.app')

@section('content')
<div class="jf-container jf-forum-page">
    @include('front.forum.partials.flash')
    <div class="jf-forum-pagehead">
        <div>
            <h1>{{ $title }}</h1>
            <p class="jf-forum-meta">{{ __('forum_social.ranking_lead') }}</p>
        </div>
    </div>
    <section class="jf-forum-panel">
        <header class="jf-forum-panel__head">
            <nav class="jf-forum-tabs" aria-label="{{ $title }}">
                @foreach (\App\Enums\Forum\ForumRankingMetric::cases() as $item)
                    <a class="{{ $metric === $item ? 'is-active' : '' }}" href="{{ route('front.forum.ranking', ['by' => $item->value]) }}">{{ __('forum_social.metric_'.$item->value) }}</a>
                @endforeach
            </nav>
        </header>
        <ol class="jf-forum-list jf-forum-social-list">
            @forelse ($members as $index => $member)
                @php $rank = $members->firstItem() + $index; @endphp
                <li>
                    <span class="jf-forum-social-rank {{ $rank <= 3 ? 'is-top' : '' }}">{{ $rank }}</span>
                    <span class="jf-forum-avatar" aria-hidden="true">{{ \App\Support\Forum\ForumLayout::initial($member->username) }}</span>
                    <div class="jf-forum-social-main">
                        <a class="jf-forum-strong" href="{{ route('front.forum.user', ['id' => $member->customer_id]) }}">{{ $member->username }}</a>
                        @if ($member->group)<span class="jf-forum-tag">{{ $member->group->t('name', $member->group->name) }}</span>@endif
                    </div>
                    <span class="jf-forum-social-score">{{ number_format((int) $member->getAttribute($metric->value)) }}</span>
                </li>
            @empty
                <li class="jf-forum-empty">{{ __('forum_social.empty_ranking') }}</li>
            @endforelse
        </ol>
    </section>
    <div class="jf-forum-pager">{{ $members->links() }}</div>
</div>
@endsection
