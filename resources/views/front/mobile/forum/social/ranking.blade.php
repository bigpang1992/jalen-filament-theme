@extends('front.mobile.layouts.app')

@php
    use App\Enums\Forum\ForumRankingMetric;
    use App\Support\Forum\ForumLayout;

    $mobileBack = route('front.forum.index');
@endphp

@section('content')
<x-m::page class="jf-m-forum-page" :title="$title" :lead="__('forum_social.ranking_lead')">
    <x-m::chips :label="$title">
        @foreach (ForumRankingMetric::cases() as $item)
            <a class="{{ $metric === $item ? 'is-active' : '' }}" href="{{ route('front.forum.ranking', ['by' => $item->value]) }}" @if ($metric === $item) aria-current="page" @endif>{{ __('forum_social.metric_'.$item->value) }}</a>
        @endforeach
    </x-m::chips>

    @if ($members->isEmpty())
        <x-m::empty :message="__('forum_social.empty_ranking')" />
    @else
        <ol class="jf-m-list">
            @foreach ($members as $index => $member)
                @php $rank = $members->firstItem() + $index; @endphp
                <li>
                    <a class="jf-m-item jf-m-forum-rank" href="{{ route('front.forum.user', ['id' => $member->customer_id]) }}">
                        <span class="jf-m-forum-rank__no{{ $rank <= 3 ? ' is-top' : '' }}">{{ $rank }}</span>
                        <span class="jf-m-avatar" aria-hidden="true">{{ ForumLayout::initial($member->username) }}</span>
                        <span class="jf-m-item__body">
                            <span class="jf-m-item__title">{{ $member->username }}</span>
                            @if ($member->group)<span><span class="jf-forum-tag">{{ $member->group->t('name', $member->group->name) }}</span></span>@endif
                        </span>
                        <strong class="jf-m-forum-rank__score">{{ number_format((int) $member->getAttribute($metric->value)) }}</strong>
                    </a>
                </li>
            @endforeach
        </ol>
    @endif
    {{ $members->links('front.mobile.pagination') }}
</x-m::page>
@endsection
