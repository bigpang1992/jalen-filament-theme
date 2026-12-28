@extends('front.mobile.layouts.account')

@section('account')
<form id="jf-m-account-settings" class="jf-m-form" method="post" action="{{ route('front.forum.my.settings.update') }}">
    @csrf
    <x-m::card as="section">
        <fieldset class="jf-m-fieldset">
            <legend>{{ __('forum_social.mute_notifications') }}</legend>
            <p class="jf-m-muted">{{ __('forum_social.mute_hint') }}</p>
            <div class="jf-m-choices jf-m-account-checks">
                @foreach ($types as $type)
                    <label>
                        <input type="checkbox" name="muted[]" value="{{ $type }}" @checked(in_array($type, $checked, true))>
                        <span>{{ __('forum_social.notice_'.$type) }}</span>
                    </label>
                @endforeach
            </div>
        </fieldset>
    </x-m::card>
    @if (\App\Support\Forum\Social\ForumMessagePolicy::enabled())
        <x-m::card as="section">
            <x-m::field :label="__('forum_social.pm_policy')">
                <select name="pm_policy" required>
                    @foreach ($policies as $option)
                        <option value="{{ $option }}" @selected(old('pm_policy', $policy) === $option)>{{ __('forum_social.policy_'.$option) }}</option>
                    @endforeach
                </select>
            </x-m::field>
        </x-m::card>
    @endif
</form>
@endsection

@section('mobile_actions')
    <x-m::button variant="primary" form="jf-m-account-settings">{{ __('forum_social.save') }}</x-m::button>
@endsection
