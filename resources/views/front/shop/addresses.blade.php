@extends('front.layouts.app')

@section('content')
@include('front.shop.partials-flash')
<div class="jf-container jf-mall-account">
    @include('front.shop.partials-account-nav')
    <section class="jf-mall-page">
        <div class="jf-mall-pagehead">
            <h1>{{ __('front.shop.addresses') }}</h1>
        </div>
        @forelse ($addresses as $address)
            <article class="jf-mall-address">
                <p><strong>{{ $address->name }}</strong> {{ $address->phone }}</p>
                <p>{{ $address->city }}@if ($address->state), {{ $address->state }}@endif @if ($address->zip){{ $address->zip }}@endif · {{ $address->street }}</p>
                @if ($address->is_default)
                    <p><span class="jf-mall-tag">{{ __('front.shop.default_address') }}</span></p>
                @endif
                <form method="post" action="{{ route('front.shop.addresses.update', ['id' => $address->id]) }}" class="jf-mall-form">
                    @csrf
                    <label>{{ __('front.cms.name') }}<input type="text" name="name" value="{{ $address->name }}" required maxlength="80"></label>
                    <label>{{ __('front.cms.phone') }}<input type="text" name="phone" value="{{ $address->phone }}" required maxlength="40"></label>
                    <label>{{ __('front.shop.city') }}<input type="text" name="city" value="{{ $address->city }}" required maxlength="80"></label>
                    <label>{{ __('distribution.front.us_state') }}
                        <select name="state">
                            <option value="">—</option>
                            @foreach (\App\Support\Distribution\UsRegionNormalizer::stateOptions() as $abbr => $label)
                                <option value="{{ $abbr }}" @selected($address->state === $abbr)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>{{ __('distribution.front.us_zip') }}<input type="text" name="zip" value="{{ $address->zip }}" maxlength="20"></label>
                    <label>{{ __('front.cms.address') }}<input type="text" name="street" value="{{ $address->street }}" required maxlength="160"></label>
                    <input type="hidden" name="country" value="{{ $address->country ?? 'us' }}">
                    <label><input type="checkbox" name="is_default" value="1" @checked($address->is_default)> {{ __('front.shop.default_address') }}</label>
                    <button class="jf-mall-btn" type="submit">{{ __('front.shop.update') }}</button>
                </form>
                <form method="post" action="{{ route('front.shop.addresses.delete', ['id' => $address->id]) }}">
                    @csrf
                    <button class="jf-mall-btn--text" type="submit">{{ __('front.shop.delete') }}</button>
                </form>
            </article>
        @empty
            <div class="jf-mall-empty">
                <p>{{ __('front.shop.addresses') }}</p>
            </div>
        @endforelse
        <form method="post" action="{{ route('front.shop.addresses.save') }}" class="jf-mall-form">
            @csrf
            <label>{{ __('front.cms.name') }}<input type="text" name="name" required maxlength="80"></label>
            <label>{{ __('front.cms.phone') }}<input type="text" name="phone" required maxlength="40"></label>
            <label>{{ __('front.shop.city') }}<input type="text" name="city" required maxlength="80"></label>
            <label>{{ __('distribution.front.us_state') }}
                <select name="state">
                    <option value="">—</option>
                    @foreach (\App\Support\Distribution\UsRegionNormalizer::stateOptions() as $abbr => $label)
                        <option value="{{ $abbr }}">{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label>{{ __('distribution.front.us_zip') }}<input type="text" name="zip" maxlength="20"></label>
            <label>{{ __('front.cms.address') }}<input type="text" name="street" required maxlength="160"></label>
            <input type="hidden" name="country" value="us">
            <label><input type="checkbox" name="is_default" value="1"> {{ __('front.shop.default_address') }}</label>
            <button class="jf-mall-btn" type="submit">{{ __('front.cms.submit') }}</button>
        </form>
    </section>
</div>
@endsection
