@extends('front.mobile.layouts.account')

@section('account')
<div class="jf-m-grid jf-m-account-stats">
    <div class="jf-m-stat"><strong>{{ $profile->credit }}</strong><span>{{ __('front.forum.credits') }}</span></div>
    <div class="jf-m-stat"><strong>{{ $profile->exp }}</strong><span>{{ __('front.forum.exp') }}</span></div>
</div>
<p class="jf-m-account-rule">
    {{ $creditRule }}
    @if ($redeemRule !== null)
        {{ $redeemRule }}
    @endif
</p>
@if ($logs->isEmpty())
    <x-m::empty :message="__('front.forum.empty')" />
@else
    <ul class="jf-m-list">
        @foreach ($logs as $log)
            @include('front.mobile.shop.member.ledger', [
                'entryReason' => \App\Support\FrontPage\AccountForum::creditReason((string) $log->reason),
                'entryTime' => $log->created_at?->format('Y-m-d H:i'),
                'entryDelta' => $log->delta,
                'entryBalance' => $log->balance,
            ])
        @endforeach
    </ul>
@endif
{{ $logs->links('front.mobile.pagination') }}
@endsection
