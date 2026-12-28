@extends('front.mobile.layouts.app')

@php
    $title = __('front.forum.nav_medals');
    $mobileBack = route('front.forum.index');
@endphp

@section('content')
<x-m::page class="jf-m-forum-page" :title="$title" :lead="__('forum_play.medals_lead')">
    @if ($medals->isEmpty())
        <x-m::empty :message="__('forum_play.medals_empty')" />
    @else
        <div class="jf-m-grid jf-m-forum-medalgrid">
            @foreach ($medals as $medal)
                @php
                    $condition = $medal->conditionType();
                    $held = in_array((int) $medal->id, $owned, true);
                @endphp
                <article class="jf-m-card jf-m-forum-medal{{ $profile && ! $held ? ' is-locked' : '' }}">
                    @include('front.forum.play.medal-icon', ['medal' => $medal, 'size' => 'jf-forum-medal--lg'])
                    <h2>{{ $medal->label() }}</h2>
                    @if ($medal->summary() !== '')<p class="jf-m-muted">{{ $medal->summary() }}</p>@endif
                    @if ($condition)
                        <p class="jf-m-muted">
                            {{ $condition->isAutomatic() ? __('forum_play.medal_rule', ['condition' => $condition->label(), 'n' => $medal->threshold]) : __('forum_play.medal_manual') }}
                        </p>
                        @if ($profile && ! $held && isset($progress[$condition->value]) && $medal->threshold > 0)
                            <progress class="jf-m-forum-progress" max="{{ $medal->threshold }}" value="{{ min($progress[$condition->value], $medal->threshold) }}">{{ $progress[$condition->value] }}</progress>
                            <span class="jf-m-muted">{{ min($progress[$condition->value], $medal->threshold) }} / {{ $medal->threshold }}</span>
                        @endif
                    @endif
                    <p class="jf-m-muted jf-m-forum-medal__foot">
                        @if ($held)<x-m::badge tone="ok">{{ __('forum_play.medal_owned') }}</x-m::badge>@endif
                        <span>{{ __('forum_play.medal_holders', ['n' => $medal->holders_count]) }}</span>
                    </p>
                </article>
            @endforeach
        </div>
    @endif
    {{ $medals->links('front.mobile.pagination') }}
</x-m::page>
@endsection
