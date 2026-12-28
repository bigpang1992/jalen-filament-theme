@extends('front.forum.my.layout')

@section('account')
<form class="jf-forum-form jf-forum-social-settings" method="post" action="{{ route('front.forum.my.settings.update') }}">
    @csrf
    <fieldset class="jf-forum-social-group">
        <legend>{{ __('forum_social.mute_notifications') }}</legend>
        <p class="jf-forum-meta">{{ __('forum_social.mute_hint') }}</p>
        <div class="jf-forum-social-checks">
            @foreach ($types as $type)
                <label>
                    <input type="checkbox" name="muted[]" value="{{ $type }}" @checked(in_array($type, $checked, true))>
                    <span>{{ __('forum_social.notice_'.$type) }}</span>
                </label>
            @endforeach
        </div>
    </fieldset>
    @if (\App\Support\Forum\Social\ForumMessagePolicy::enabled())
        <label class="jf-forum-field">
            <span>{{ __('forum_social.pm_policy') }}</span>
            <select name="pm_policy" required>
                @foreach ($policies as $option)
                    <option value="{{ $option }}" @selected(old('pm_policy', $policy) === $option)>{{ __('forum_social.policy_'.$option) }}</option>
                @endforeach
            </select>
        </label>
    @endif
    <button class="jf-forum-btn" type="submit">{{ __('forum_social.save') }}</button>
</form>
@endsection
