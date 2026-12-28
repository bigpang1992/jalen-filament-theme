@extends('front.mobile.layouts.account')

@section('account')
@include('front.mobile.shop.member.balance', [
    'balanceLabel' => __('front.shop.points'),
    'balanceValue' => (int) $member->points,
    'balanceNote' => __('front.shop.points_rule'),
])

@if ($logs->isEmpty())
    <x-m::empty :message="__('front.shop.empty')" />
@else
    <ul class="jf-m-list">
        @foreach ($logs as $log)
            @include('front.mobile.shop.member.ledger', [
                'entryReason' => $log->reason,
                'entryTime' => null,
                'entryDelta' => $log->delta,
                'entryBalance' => __('front_mobile_account.balance').' '.$log->balance,
            ])
        @endforeach
    </ul>
@endif
{{ $logs->links('front.mobile.pagination') }}
@endsection
