@extends('front.forum.my.layout')

@php
    use App\Enums\Forum\ForumPropAction;
    use App\Enums\Forum\ForumPropEffect;
    use App\Support\Forum\Play\Props\PropEffects;
@endphp

@section('account')
<div class="jf-forum-actions jf-forum-play-top">
    <a class="jf-forum-btn jf-forum-btn--ghost" href="{{ route('front.forum.props') }}">{{ __('front.forum.nav_props') }}</a>
</div>
<ul class="jf-forum-list">
    @forelse ($bag as $item)
        @php $bagEffect = PropEffects::of($item->prop); @endphp
        <li class="jf-forum-bag-item">
            <div>
                <span class="jf-forum-strong">{{ $item->prop->label() }} × {{ $item->qty }}</span>
                <p class="jf-forum-meta">
                    {{ $item->prop->effectType()->label() }}
                    @if ($bagEffect->isTimed()) · {{ __('forum_play.prop_duration', ['n' => $item->prop->duration_hours]) }}@endif
                </p>
                @if ($item->prop->summary() !== '')<p class="jf-forum-meta">{{ $item->prop->summary() }}</p>@endif
            </div>
            @if ($bagEffect->target()->needsThread() && $threads === [])
                <span class="jf-forum-meta">{{ __('forum_play.no_usable_threads') }}</span>
            @else
                @include('front.forum.play.prop-use', ['item' => $item, 'fixedThread' => null])
            @endif
        </li>
    @empty
        <li class="jf-forum-empty">{{ __('forum_play.bag_empty') }}</li>
    @endforelse
</ul>

<h2 class="jf-forum-play-subhead">{{ __('forum_play.prop_logs') }}</h2>
<ul class="jf-forum-list">
    @forelse ($logs as $log)
        <li>
            <span>
                {{ ForumPropAction::tryFrom((string) $log->action)?->label() }}
                · {{ $log->prop?->label() ?? ForumPropEffect::tryFrom((string) $log->effect)?->label() }}
                × {{ $log->qty }}
                @if ($log->cost > 0) · {{ __('forum_play.credits_n', ['n' => $log->cost]) }}@endif
                @if ($log->detail)<span class="jf-forum-meta">{{ $log->detail }}</span>@endif
            </span>
            <span class="jf-forum-meta">{{ $log->created_at?->format('Y-m-d H:i') }}</span>
        </li>
    @empty
        <li class="jf-forum-empty">{{ __('front.forum.empty') }}</li>
    @endforelse
</ul>
<div class="jf-forum-pager">{{ $logs->links() }}</div>
@endsection
