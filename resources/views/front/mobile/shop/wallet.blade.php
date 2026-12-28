@extends('front.mobile.layouts.account')

@php
    use App\Support\ShopMoney;
@endphp

@section('account')
@include('front.mobile.shop.member.balance', [
    'balanceLabel' => __('front.shop.wallet'),
    'balanceValue' => ShopMoney::format($member->balance),
    'balanceNote' => ! empty($canRecharge) ? __('front.shop.wallet_lead') : __('front.shop.wallet_recharge_closed'),
])

@if (! empty($canRecharge))
    <x-m::card as="section">
        <form method="post" action="{{ route('front.shop.wallet.recharge') }}" class="jf-m-form">
            @csrf
            <x-m::field :label="__('front.shop.wallet_amount')">
                <input type="number" name="amount" min="1" max="5000" step="0.01" value="50" required inputmode="decimal" enterkeyhint="done">
            </x-m::field>
            <x-m::button variant="primary" block>{{ __('front.shop.wallet_recharge') }}</x-m::button>
        </form>
    </x-m::card>
@endif

<x-m::section :title="__('front.shop.wallet_logs')">
    @if ($logs->isEmpty())
        <x-m::empty :message="__('front.shop.empty')" />
    @else
        <ul class="jf-m-list">
            @foreach ($logs as $log)
                @include('front.mobile.shop.member.ledger', [
                    'entryReason' => $log->reason,
                    'entryTime' => $log->created_at?->format('Y-m-d H:i'),
                    'entryDelta' => $log->delta,
                    'entryBalance' => ShopMoney::format($log->balance),
                ])
            @endforeach
        </ul>
    @endif
</x-m::section>
{{ $logs->links('front.mobile.pagination') }}
@endsection
