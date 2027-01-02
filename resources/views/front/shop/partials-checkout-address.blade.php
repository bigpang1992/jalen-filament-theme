@php
    $isPickup = $deliveryNow === 'pickup';
    $hasSaved = $addresses->isNotEmpty() && ! $isPickup;
    $chosenId = (string) (session()->hasOldInput('address_id') ? old('address_id') : $defaultAddress?->id);
    if ($chosenId !== '' && ! $addresses->contains('id', (int) $chosenId)) {
        $chosenId = '';
    }
    $prefill = $hasSaved ? null : $defaultAddress;
@endphp
<section class="jf-mall-block">
    <h2>{{ $isPickup ? __('front_feedback.contexts.pickup.name') : __('front.shop.addresses') }}</h2>
    @if ($hasSaved)
        <div class="jf-mall-form jf-mall-form--wide">
            <label>{{ __('front_feedback.fields.address_id') }}
                <select name="address_id" data-jf-address>
                    @foreach ($addresses as $address)
                        <option value="{{ $address->id }}" @selected($chosenId === (string) $address->id)>
                            {{ $address->name }} {{ $address->phone }} {{ $address->city }} {{ $address->street }}
                        </option>
                    @endforeach
                    <option value="" @selected($chosenId === '')>{{ __('front_feedback.ui.new_address') }}</option>
                </select>
            </label>
            <p class="jf-mall-muted" data-jf-address-saved hidden>{{ __('front_feedback.ui.saved_address_hint') }}</p>
        </div>
    @endif
    <div class="jf-mall-form jf-mall-form--wide jf-mall-addr-grid">
        <label data-jf-address-new>{{ __($isPickup ? 'front_feedback.contexts.pickup.name' : 'front_feedback.contexts.shipping.name') }}<input type="text" name="name" value="{{ old('name', $prefill?->name ?? $member?->name) }}" maxlength="80" autocomplete="name"></label>
        <label data-jf-address-new>{{ __('front_feedback.fields.phone') }}<input type="tel" name="phone" value="{{ old('phone', $prefill?->phone ?? $member?->phone) }}" maxlength="40" autocomplete="tel"></label>
        @unless ($member)
            <label class="is-full">{{ __('front.cms.email') }}<input type="email" name="email" value="{{ old('email') }}" required maxlength="120" autocomplete="email"></label>
        @endunless
        @unless ($isPickup)
            <label data-jf-address-new>{{ __('distribution.front.us_state') }}
                <select name="state" autocomplete="address-level1">
                    <option value="">—</option>
                    @foreach (\App\Support\Distribution\UsRegionNormalizer::stateOptions() as $abbr => $label)
                        <option value="{{ $abbr }}" @selected(old('state', $prefill?->state) === $abbr)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label data-jf-address-new>{{ __('front.shop.city') }}<input type="text" name="city" value="{{ old('city', $prefill?->city) }}" maxlength="80" autocomplete="address-level2"></label>
            <label data-jf-address-new>{{ __('distribution.front.us_zip') }}<input type="text" name="zip" value="{{ old('zip', $prefill?->zip) }}" maxlength="20" autocomplete="postal-code"></label>
            <label data-jf-address-new>{{ __('front_feedback.fields.street') }}<input type="text" name="street" value="{{ old('street', $prefill?->street) }}" maxlength="160" autocomplete="street-address"></label>
            <input type="hidden" name="country" value="{{ old('country', $prefill?->country ?? 'us') }}">
        @endunless
        <label class="is-full">{{ __('front.shop.notes') }}<textarea name="notes" rows="3" maxlength="400">{{ old('notes') }}</textarea></label>
    </div>
</section>
