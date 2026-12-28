@if (! $thread && \App\Support\Forum\Play\ForumBounties::isEnabled())
    @php $bountyMax = \App\Support\Forum\ForumSettings::int('bounty_max'); @endphp
    <label class="jf-forum-field">
        <span>{{ __('forum_play.bounty_field') }}</span>
        <input type="number" name="bounty" min="0" max="{{ $bountyMax }}" step="1" value="{{ old('bounty') }}" placeholder="0">
        <small class="jf-forum-meta">{{ __('forum_play.bounty_hint', ['max' => $bountyMax, 'balance' => $profile->credit]) }}</small>
    </label>
@endif
