<form class="jf-m-form" method="post" action="{{ route('front.cms.contact.submit') }}">
    @csrf
    @if ($source ?? null)
        <input type="hidden" name="source" value="{{ $source }}">
    @endif
    <x-m::field :label="__('front.cms.name')">
        <input type="text" name="name" value="{{ old('name') }}" required maxlength="80" autocomplete="name">
    </x-m::field>
    <x-m::field :label="__('front.cms.phone')">
        <input type="tel" name="phone" value="{{ old('phone') }}" maxlength="40" autocomplete="tel" inputmode="tel" dir="ltr">
    </x-m::field>
    <x-m::field :label="__('front.cms.email')">
        <input type="email" name="email" value="{{ old('email') }}" maxlength="120" autocomplete="email" inputmode="email" dir="ltr">
    </x-m::field>
    <x-m::field :label="$subjectLabel ?? __('front.cms.subject')">
        <input type="text" name="subject" value="{{ old('subject', $subjectValue ?? null) }}" maxlength="160">
    </x-m::field>
    <x-m::field :label="__('front.cms.message')">
        <textarea name="message" rows="5" required maxlength="4000">{{ old('message') }}</textarea>
    </x-m::field>
    <x-m::button variant="primary" block>{{ __('front.cms.submit') }}</x-m::button>
</form>
