@extends('front.mobile.layouts.account')

@php
    use App\Support\FrontPage\AccountForum;
@endphp

@section('account')
@if (Route::has('front.forum.my.settings') || $unread > 0)
    <div class="jf-m-account-toolbar">
        @if ($unread > 0)
            <form method="post" action="{{ route('front.forum.my.notifications.read') }}">
                @csrf
                <x-m::button variant="soft" size="sm"><x-m::icon name="check" size="16" />{{ __('front.forum.mark_read') }}</x-m::button>
            </form>
        @endif
        @if (Route::has('front.forum.my.settings'))
            <x-m::button variant="ghost" size="sm" :href="route('front.forum.my.settings')">{{ __('front.forum.nav_my_settings') }}</x-m::button>
        @endif
    </div>
@endif

@if ($notifications->isEmpty())
    <x-m::empty :message="__('front.forum.empty')" />
@else
    <ul class="jf-m-list">
        @foreach ($notifications as $note)
            @php $noteTarget = AccountForum::noticeTarget($note); @endphp
            <li @class(['jf-m-account-entry', 'jf-m-account-note', 'is-unread' => ! $note->read_at])>
                <p class="jf-m-account-note__text">{{ AccountForum::noticeText($note) }}</p>
                @if ($noteTarget && $noteTarget['url'] !== null)
                    <a class="jf-m-account-entry__title jf-m-link" href="{{ $noteTarget['url'] }}">{{ $noteTarget['label'] }}</a>
                @elseif ($noteTarget)
                    <span class="jf-m-muted">{{ $noteTarget['label'] }}</span>
                @endif
                <span class="jf-m-account-entry__meta">{{ $note->created_at?->diffForHumans() }}</span>
            </li>
        @endforeach
    </ul>
@endif
{{ $notifications->links('front.mobile.pagination') }}
@endsection
