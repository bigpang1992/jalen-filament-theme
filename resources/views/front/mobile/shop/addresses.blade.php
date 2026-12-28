@extends('front.mobile.layouts.account')

@section('account')
@forelse ($addresses as $address)
    <x-m::card class="jf-m-account-address">
        <div class="jf-m-account-address__head">
            <strong>{{ $address->name }}</strong>
            <bdi>{{ $address->phone }}</bdi>
            @if ($address->is_default)
                <x-m::badge>{{ __('front.shop.default_address') }}</x-m::badge>
            @endif
        </div>
        <p class="jf-m-account-address__line">{{ $address->city }} {{ $address->street }}</p>
        <div class="jf-m-account-cardfoot">
            <x-m::sheet :label="__('front.shop.update')" icon="edit">
                <form method="post" action="{{ route('front.shop.addresses.update', ['id' => $address->id]) }}" class="jf-m-form">
                    @csrf
                    @include('front.mobile.shop.member.address-fields', ['editing' => $address])
                    <x-m::button variant="primary" block>{{ __('front.shop.update') }}</x-m::button>
                </form>
            </x-m::sheet>
            <form method="post" action="{{ route('front.shop.addresses.delete', ['id' => $address->id]) }}">
                @csrf
                <x-m::button variant="ghost" size="sm" class="jf-m-account-danger">{{ __('front.shop.delete') }}</x-m::button>
            </form>
        </div>
    </x-m::card>
@empty
    <x-m::empty :message="__('front_mobile_account.addresses_empty')" />
@endforelse

<details class="jf-m-fold" @if ($addresses->isEmpty()) open @endif>
    <summary><span class="jf-m-account-summary"><x-m::icon name="plus" size="18" />{{ __('front_mobile_account.add_address') }}</span></summary>
    <div class="jf-m-fold__body">
        <form method="post" action="{{ route('front.shop.addresses.save') }}" class="jf-m-form">
            @csrf
            @include('front.mobile.shop.member.address-fields', ['editing' => null])
            <x-m::button variant="primary" block>{{ __('front.cms.submit') }}</x-m::button>
        </form>
    </div>
</details>
@endsection
