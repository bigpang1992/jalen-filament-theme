@extends('front.forum.my.layout')

@section('account')
@if (Route::has('front.forum.my.settings'))
    <p><a class="jf-forum-link" href="{{ route('front.forum.my.settings') }}">{{ __('front.forum.nav_my_settings') }}</a></p>
@endif
@if ($unread > 0)
    <form method="post" action="{{ route('front.forum.my.notifications.read') }}">
        @csrf
        <button class="jf-forum-btn jf-forum-btn--sm jf-forum-btn--ghost" type="submit">{{ __('front.forum.mark_read') }}</button>
    </form>
@endif
<ul class="jf-forum-list">
    @forelse ($notifications as $note)
        <li class="{{ $note->read_at ? '' : 'is-unread' }}">
            <div>
                <p>{{ \App\Support\FrontPage\AccountForum::noticeText($note) }}</p>
                @php $noteTarget = \App\Support\FrontPage\AccountForum::noticeTarget($note); @endphp
                @if ($noteTarget && $noteTarget['url'] !== null)
                    <a class="jf-forum-strong" href="{{ $noteTarget['url'] }}">{{ $noteTarget['label'] }}</a>
                @elseif ($noteTarget)
                    <span class="jf-forum-meta">{{ $noteTarget['label'] }}</span>
                @endif
            </div>
            <span class="jf-forum-meta">{{ $note->created_at?->diffForHumans() }}</span>
        </li>
    @empty
        <li class="jf-forum-empty">{{ __('front.forum.empty') }}</li>
    @endforelse
</ul>
<div class="jf-forum-pager">{{ $notifications->links() }}</div>
@endsection
