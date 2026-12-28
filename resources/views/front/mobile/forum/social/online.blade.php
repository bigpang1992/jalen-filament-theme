@extends('front.mobile.layouts.app')

@php
    $mobileBack = route('front.forum.index');
@endphp

@section('content')
<x-m::page class="jf-m-forum-page" :title="$title" :lead="__('forum_social.online_lead', ['n' => $members->total(), 'minutes' => $minutes])">
    @if ($members->isEmpty())
        <x-m::empty :message="__('forum_social.empty_online')" />
    @else
        <ul class="jf-m-list">
            @foreach ($members as $member)
                <li>
                    <a class="jf-m-item" href="{{ route('front.forum.user', ['id' => $member->customer_id]) }}">
                        <span class="jf-m-avatar jf-forum-social-online" aria-hidden="true">{{ \App\Support\Forum\ForumLayout::initial($member->username) }}</span>
                        <span class="jf-m-item__body">
                            <span class="jf-m-item__title">{{ $member->username }}</span>
                            <span class="jf-m-item__meta">@if ($member->group){{ $member->group->t('name', $member->group->name) }} · @endif{{ $member->last_active_at?->diffForHumans() }}</span>
                        </span>
                        <x-m::icon name="next" size="18" class="jf-m-item__go" />
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
    {{ $members->links('front.mobile.pagination') }}
</x-m::page>
@endsection
