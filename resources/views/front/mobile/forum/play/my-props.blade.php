@extends('front.mobile.layouts.account')

@php
    use App\Enums\Forum\ForumPropAction;
    use App\Enums\Forum\ForumPropEffect;
    use App\Support\Forum\Play\Props\PropEffects;
@endphp

@section('account')
<x-m::button variant="soft" block :href="route('front.forum.props')"><x-m::icon name="bag" size="18" />{{ __('front.forum.nav_props') }}</x-m::button>
@forelse ($bag as $item)
    @php $bagEffect = PropEffects::of($item->prop); @endphp
    <x-m::card class="jf-m-account-prop">
        <div class="jf-m-between">
            <strong class="jf-m-account-entry__title">{{ $item->prop->label() }}</strong>
            <x-m::badge dir="ltr">× {{ $item->qty }}</x-m::badge>
        </div>
        <p class="jf-m-muted">
            {{ $item->prop->effectType()->label() }}
            @if ($bagEffect->isTimed()) · {{ __('forum_play.prop_duration', ['n' => $item->prop->duration_hours]) }}@endif
        </p>
        @if ($item->prop->summary() !== '')<p class="jf-m-muted">{{ $item->prop->summary() }}</p>@endif
        <div class="jf-m-account-prop__use">
            @if ($bagEffect->target()->needsThread() && $threads === [])
                <span class="jf-m-muted">{{ __('forum_play.no_usable_threads') }}</span>
            @else
                @include('front.forum.play.prop-use', ['item' => $item, 'fixedThread' => null])
            @endif
        </div>
    </x-m::card>
@empty
    <x-m::empty :message="__('forum_play.bag_empty')" />
@endforelse

<x-m::section :title="__('forum_play.prop_logs')">
    @if ($logs->isEmpty())
        <x-m::empty :message="__('front.forum.empty')" />
    @else
        <ul class="jf-m-list">
            @foreach ($logs as $log)
                <li class="jf-m-account-entry">
                    <span class="jf-m-account-ledger__reason">
                        {{ ForumPropAction::tryFrom((string) $log->action)?->label() }}
                        · {{ $log->prop?->label() ?? ForumPropEffect::tryFrom((string) $log->effect)?->label() }}
                        × {{ $log->qty }}
                        @if ($log->cost > 0) · {{ __('forum_play.credits_n', ['n' => $log->cost]) }}@endif
                    </span>
                    @if ($log->detail)<span class="jf-m-muted">{{ $log->detail }}</span>@endif
                    <time class="jf-m-account-entry__meta" dir="ltr">{{ $log->created_at?->format('Y-m-d H:i') }}</time>
                </li>
            @endforeach
        </ul>
    @endif
</x-m::section>
{{ $logs->links('front.mobile.pagination') }}
@endsection
