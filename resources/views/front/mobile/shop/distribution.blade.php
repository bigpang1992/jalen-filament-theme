@extends('front.mobile.layouts.account')

@php
    use App\Support\ShopMoney;
@endphp

@section('account')
@include('front.mobile.shop.member.balance', [
    'balanceLabel' => __('distribution.front.available_amount'),
    'balanceValue' => ShopMoney::format($account->available_amount),
    'balanceNote' => __('distribution.front.pending_amount').': '.ShopMoney::format($account->pending_amount).' · '.__('distribution.front.team_count').': '.($member->distStat?->team_count ?? 0),
])

<x-m::card as="section">
    <div class="jf-m-form">
        <x-m::field :label="__('distribution.front.invite_code')">
            <input type="text" readonly value="{{ $member->invite_code }}">
        </x-m::field>
        <x-m::field :label="__('distribution.front.invite_link')">
            <input type="text" readonly value="{{ $inviteLink }}">
        </x-m::field>
    </div>
</x-m::card>

<x-m::section :title="__('distribution.front.withdraw_heading')">
    <x-m::card as="section">
        <form method="post" action="{{ route('front.shop.distribution.withdraw') }}" class="jf-m-form">
            @csrf
            <x-m::field :label="__('distribution.front.withdraw_amount')">
                <input type="number" name="amount" min="{{ $settings->min_withdraw }}" step="0.01" required inputmode="decimal">
            </x-m::field>
            <x-m::field :label="__('distribution.front.withdraw_method')">
                <select name="method" required>
                    @if ($settings->allow_transfer_to_wallet)
                        <option value="wallet">{{ __('distribution.front.method_wallet') }}</option>
                    @endif
                    <option value="bank">{{ __('distribution.front.method_bank') }}</option>
                    <option value="paypal">{{ __('distribution.front.method_paypal') }}</option>
                    <option value="stripe_connect">{{ __('distribution.front.method_stripe_connect') }}</option>
                </select>
            </x-m::field>
            <x-m::field :label="__('distribution.front.withdraw_account')">
                <input type="text" name="payout_account" maxlength="255">
            </x-m::field>
            <x-m::button variant="primary" block>{{ __('distribution.front.withdraw_submit') }}</x-m::button>
        </form>
    </x-m::card>
</x-m::section>

<x-m::section :title="__('distribution.front.tax_heading')">
    <x-m::card as="section">
        @if ($taxProfile)
            <p class="jf-m-muted">{{ __('distribution.front.tax_current') }}: {{ $taxProfile->maskedTaxId() }} ({{ $taxProfile->status }})</p>
        @endif
        <form method="post" action="{{ route('front.shop.distribution.tax') }}" class="jf-m-form">
            @csrf
            <x-m::field :label="__('distribution.front.tax_form_type')">
                <select name="tax_form_type" required>
                    <option value="w9" @selected($taxProfile?->tax_form_type?->value === 'w9')>W-9 (US Person)</option>
                    <option value="w8ben" @selected($taxProfile?->tax_form_type?->value === 'w8ben')>W-8BEN (Non-US)</option>
                </select>
            </x-m::field>
            <x-m::field :label="__('distribution.front.tax_legal_name')">
                <input type="text" name="legal_name" value="{{ old('legal_name', $taxProfile?->legal_name) }}" required maxlength="120">
            </x-m::field>
            <x-m::field :label="__('distribution.front.tax_id')">
                <input type="password" name="tax_id" required minlength="4" maxlength="40" autocomplete="off">
            </x-m::field>
            <x-m::field :label="__('distribution.front.tax_country')">
                <input type="text" name="country" value="{{ old('country', $taxProfile?->country ?? 'us') }}" maxlength="8">
            </x-m::field>
            <x-m::button variant="secondary" block>{{ __('distribution.front.tax_submit') }}</x-m::button>
        </form>
    </x-m::card>
</x-m::section>

<x-m::section :title="__('distribution.front.recent_commissions')">
    @if ($commissions->isEmpty())
        <x-m::empty :message="__('distribution.front.empty')" />
    @else
        <ul class="jf-m-list">
            @foreach ($commissions as $item)
                @include('front.mobile.shop.member.ledger', [
                    'entryReason' => ($item->source_type?->label() ?? '').' · '.($item->status?->label() ?? ''),
                    'entryTime' => $item->created_at?->format('Y-m-d H:i'),
                    'entryDelta' => $item->amount,
                    'entryBalance' => ShopMoney::format($item->base_amount),
                ])
            @endforeach
        </ul>
    @endif
</x-m::section>
@endsection
