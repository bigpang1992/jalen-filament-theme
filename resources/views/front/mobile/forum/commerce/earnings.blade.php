@extends('front.mobile.layouts.account')

@php
    use App\Models\Forum\ForumThread;
    use App\Support\Forum\ForumProfiles;
@endphp

@section('account')
<div class="jf-m-grid jf-m-grid--3 jf-m-account-stats">
    <div class="jf-m-stat"><strong>@money($summary['total'])</strong><span>{{ __('forum_commerce.earnings_total') }}</span></div>
    <div class="jf-m-stat"><strong>@money($summary['revoked'])</strong><span>{{ __('forum_commerce.earnings_revoked') }}</span></div>
    <div class="jf-m-stat"><strong>{{ $summary['count'] }}</strong><span>{{ __('forum_commerce.earnings_count') }}</span></div>
</div>
@if ($debt > 0)
    <p class="jf-m-account-notice">{{ __('forum_commerce.earnings_debt') }} @money($debt)</p>
@endif
<p class="jf-m-account-rule">{{ __('forum_commerce.earnings_hint', ['percent' => \App\Support\Forum\ForumSettings::int('paid_thread_author_percent')]) }}</p>
@if ($records->isEmpty())
    <x-m::empty :message="__('forum_commerce.earnings_empty')" />
@else
    <ul class="jf-m-list">
        @foreach ($records as $record)
            <li @class(['jf-m-account-ledger', 'is-revoked' => $record->revoked_at])>
                <div class="jf-m-account-ledger__main">
                    @if ($record->thread && $record->thread->status !== ForumThread::DELETED)
                        <a class="jf-m-account-entry__title" href="{{ route('front.forum.thread', ['id' => $record->thread->id]) }}">{{ $record->thread->title }}</a>
                    @else
                        <span class="jf-m-account-ledger__reason">{{ $record->thread?->title }}</span>
                    @endif
                    <p class="jf-m-muted">
                        {{ ForumProfiles::displayName($record->customer) }} · <bdi dir="ltr">{{ $record->created_at?->format('Y-m-d H:i') }}</bdi>
                        · {{ __('forum_commerce.paid_amount') }} @money($record->amount)
                    </p>
                </div>
                <div class="jf-m-account-ledger__sum">
                    <b class="{{ $record->revoked_at ? 'is-minus' : 'is-plus' }}" dir="ltr">+@money($record->author_share)</b>
                    @if ($record->revoked_at)
                        <x-m::badge tone="warn">{{ __('forum_commerce.revoked') }}</x-m::badge>
                    @endif
                </div>
            </li>
        @endforeach
    </ul>
@endif
{{ $records->links('front.mobile.pagination') }}
@endsection
