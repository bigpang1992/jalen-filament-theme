@extends('front.layouts.app')

@section('content')
@include('front.shop.partials-flash')
<div class="jf-container jf-mall-account">
    @include('front.shop.partials-account-nav')
    <section class="jf-mall-page">
        <div class="jf-mall-pagehead">
            <h1>{{ __('distribution.front.title') }}</h1>
        </div>

        <div class="jf-mall-statgrid">
            <article>
                <p>{{ __('distribution.front.agent_level') }}</p>
                <strong>{{ $member->agentLevel?->name ?? '—' }}</strong>
            </article>
            <article>
                <p>{{ __('distribution.front.member_level') }}</p>
                <strong>{{ $member->customerGroup?->name ?? '—' }}</strong>
            </article>
            <article>
                <p>{{ __('distribution.front.direct_count') }} / {{ __('distribution.front.team_count') }}</p>
                <strong>{{ $member->distStat?->direct_count ?? 0 }} / {{ $member->distStat?->team_count ?? 0 }}</strong>
            </article>
            <article>
                <p>{{ __('distribution.front.team_sales') }}</p>
                <strong>@money($member->distStat?->team_sales ?? 0)</strong>
            </article>
            <article>
                <p>{{ __('distribution.front.pending_amount') }}</p>
                <strong>@money($account->pending_amount)</strong>
            </article>
            <article>
                <p>{{ __('distribution.front.available_amount') }}</p>
                <strong>@money($account->available_amount)</strong>
            </article>
            <article>
                <p>{{ __('distribution.front.frozen_amount') }}</p>
                <strong>@money($account->frozen_amount)</strong>
            </article>
            <article>
                <p>{{ __('distribution.front.total_earned') }}</p>
                <strong>@money($account->total_earned)</strong>
            </article>
        </div>

        <div class="jf-mall-form">
            <label>{{ __('distribution.front.invite_code') }}
                <input type="text" readonly value="{{ $member->invite_code }}">
            </label>
            <label>{{ __('distribution.front.invite_link') }}
                <input type="text" readonly value="{{ $inviteLink }}">
            </label>
        </div>

        <h2>{{ __('distribution.front.withdraw_heading') }}</h2>
        <form method="post" action="{{ route('front.shop.distribution.withdraw') }}" class="jf-mall-form">
            @csrf
            <label>{{ __('distribution.front.withdraw_amount') }}
                <input type="number" name="amount" min="{{ $settings->min_withdraw }}" step="0.01" required>
            </label>
            <label>{{ __('distribution.front.withdraw_method') }}
                <select name="method" required>
                    @if ($settings->allow_transfer_to_wallet)
                        <option value="wallet">{{ __('distribution.front.method_wallet') }}</option>
                    @endif
                    <option value="bank">{{ __('distribution.front.method_bank') }}</option>
                    <option value="paypal">{{ __('distribution.front.method_paypal') }}</option>
                    <option value="stripe_connect">{{ __('distribution.front.method_stripe_connect') }}</option>
                </select>
            </label>
            <label>{{ __('distribution.front.withdraw_account') }}
                <input type="text" name="payout_account" maxlength="255">
            </label>
            <button class="jf-mall-btn" type="submit">{{ __('distribution.front.withdraw_submit') }}</button>
        </form>

        <h2>{{ __('distribution.front.tax_heading') }}</h2>
        @if ($taxProfile)
            <p class="jf-mall-muted">{{ __('distribution.front.tax_current') }}：{{ $taxProfile->tax_form_type?->label() }} · {{ $taxProfile->maskedTaxId() }}（{{ $taxProfile->status }}）</p>
        @endif
        <form method="post" action="{{ route('front.shop.distribution.tax') }}" class="jf-mall-form">
            @csrf
            <label>{{ __('distribution.front.tax_form_type') }}
                <select name="tax_form_type" required>
                    <option value="w9" @selected($taxProfile?->tax_form_type?->value === 'w9')>W-9 (US Person)</option>
                    <option value="w8ben" @selected($taxProfile?->tax_form_type?->value === 'w8ben')>W-8BEN (Non-US)</option>
                </select>
            </label>
            <label>{{ __('distribution.front.tax_legal_name') }}
                <input type="text" name="legal_name" value="{{ old('legal_name', $taxProfile?->legal_name) }}" required maxlength="120">
            </label>
            <label>{{ __('distribution.front.tax_id') }}
                <input type="password" name="tax_id" required minlength="4" maxlength="40" autocomplete="off">
            </label>
            <label>{{ __('distribution.front.tax_country') }}
                <input type="text" name="country" value="{{ old('country', $taxProfile?->country ?? 'us') }}" maxlength="8">
            </label>
            <label>{{ __('distribution.front.tax_address') }}
                <input type="text" name="address" value="{{ old('address', $taxProfile?->address) }}" maxlength="255">
            </label>
            <button class="jf-mall-btn" type="submit">{{ __('distribution.front.tax_submit') }}</button>
        </form>

        <h2>{{ __('distribution.front.recent_commissions') }}</h2>
        <ul class="jf-mall-news">
            @forelse ($commissions as $item)
                <li>
                    {{ $item->created_at?->format('Y-m-d H:i') }} · {{ $item->order?->number ?? '#'.$item->order_id }}
                    · {{ $item->source_type?->label() }} ({{ $item->rate }}%)
                    · @money($item->amount) · {{ $item->status?->label() }}
                </li>
            @empty
                <li>{{ __('distribution.front.empty') }}</li>
            @endforelse
        </ul>

        <h2>{{ __('distribution.front.recent_withdrawals') }}</h2>
        <ul class="jf-mall-news">
            @forelse ($withdrawals as $wd)
                <li>
                    {{ $wd->created_at?->format('Y-m-d H:i') }} · {{ $wd->number }}
                    · {{ $wd->method }} · @money($wd->amount) · {{ $wd->status?->label() }}
                </li>
            @empty
                <li>{{ __('distribution.front.empty') }}</li>
            @endforelse
        </ul>
    </section>
</div>
@endsection
