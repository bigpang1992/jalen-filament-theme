<x-m::field :label="__('front.cms.name')">
    <input type="text" name="name" value="{{ $editing?->name }}" required maxlength="80" autocomplete="name" enterkeyhint="next">
</x-m::field>
<x-m::field :label="__('front.cms.phone')">
    <input type="tel" name="phone" value="{{ $editing?->phone }}" required maxlength="40" autocomplete="tel" inputmode="tel" enterkeyhint="next" dir="ltr">
</x-m::field>
<x-m::field :label="__('distribution.front.us_state')">
    <select name="state" autocomplete="address-level1">
        <option value="">—</option>
        @foreach (\App\Support\Distribution\UsRegionNormalizer::stateOptions() as $abbr => $label)
            <option value="{{ $abbr }}" @selected($editing?->state === $abbr)>{{ $label }}</option>
        @endforeach
    </select>
</x-m::field>
<x-m::field :label="__('front.shop.city')">
    <input type="text" name="city" value="{{ $editing?->city }}" required maxlength="80" autocomplete="address-level2" enterkeyhint="next">
</x-m::field>
<x-m::field :label="__('distribution.front.us_zip')">
    <input type="text" name="zip" value="{{ $editing?->zip }}" maxlength="20" autocomplete="postal-code" enterkeyhint="next">
</x-m::field>
<input type="hidden" name="country" value="{{ $editing?->country ?? 'us' }}">
<x-m::field :label="__('front.cms.address')">
    <input type="text" name="street" value="{{ $editing?->street }}" required maxlength="160" autocomplete="street-address" enterkeyhint="done">
</x-m::field>
<label class="jf-m-check"><input type="checkbox" name="is_default" value="1" @checked($editing?->is_default)> {{ __('front.shop.default_address') }}</label>
