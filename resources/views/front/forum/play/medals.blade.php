@extends('front.layouts.app')

@php
    $title = __('front.forum.nav_medals');
@endphp

@section('content')
<div class="jf-container jf-forum-page">
    @include('front.forum.partials.flash')
    <div class="jf-forum-pagehead">
        <div>
            <h1>{{ $title }}</h1>
            <p class="jf-forum-meta">{{ __('forum_play.medals_lead') }}</p>
        </div>
    </div>
    <div class="jf-forum-play-grid">
        @forelse ($medals as $medal)
            @php
                $condition = $medal->conditionType();
                $held = in_array((int) $medal->id, $owned, true);
            @endphp
            <article class="jf-forum-panel jf-forum-play-card jf-forum-medal-card {{ $profile && ! $held ? 'is-locked' : '' }}">
                @include('front.forum.play.medal-icon', ['medal' => $medal, 'size' => 'jf-forum-medal--lg'])
                <h2>{{ $medal->label() }}</h2>
                @if ($medal->summary() !== '')<p class="jf-forum-meta">{{ $medal->summary() }}</p>@endif
                @if ($condition)
                    <p class="jf-forum-meta">
                        {{ $condition->isAutomatic() ? __('forum_play.medal_rule', ['condition' => $condition->label(), 'n' => $medal->threshold]) : __('forum_play.medal_manual') }}
                    </p>
                    @if ($profile && ! $held && isset($progress[$condition->value]) && $medal->threshold > 0)
                        <progress class="jf-forum-progress" max="{{ $medal->threshold }}" value="{{ min($progress[$condition->value], $medal->threshold) }}">{{ $progress[$condition->value] }}</progress>
                        <span class="jf-forum-meta">{{ min($progress[$condition->value], $medal->threshold) }} / {{ $medal->threshold }}</span>
                    @endif
                @endif
                <p class="jf-forum-meta">
                    @if ($held)<span class="jf-forum-tag jf-forum-tag--type">{{ __('forum_play.medal_owned') }}</span>@endif
                    {{ __('forum_play.medal_holders', ['n' => $medal->holders_count]) }}
                </p>
            </article>
        @empty
            <p class="jf-forum-panel jf-forum-empty jf-forum-play-grid__empty">{{ __('forum_play.medals_empty') }}</p>
        @endforelse
    </div>
    <div class="jf-forum-pager">{{ $medals->links() }}</div>
</div>
@endsection
