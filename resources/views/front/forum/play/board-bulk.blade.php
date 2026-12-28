@php
    use App\Support\Forum\Play\ForumBulkModeration;
    $bulkTargets = ForumBulkModeration::moveTargets($profile);
@endphp
<form class="jf-forum-form jf-forum-bulkbar" id="jf-forum-bulk" method="post" action="{{ route('front.forum.moderate.bulk') }}" data-forum-confirm="{{ __('forum_play.confirm_bulk') }}">
    @csrf
    <span class="jf-forum-strong">{{ __('forum_play.bulk_moderate') }}</span>
    <select name="action" aria-label="{{ __('forum_play.bulk_moderate') }}">
        @foreach (ForumBulkModeration::BOARD_ACTIONS as $bulkAction)
            <option value="{{ $bulkAction }}">{{ __('front.forum.mod_'.$bulkAction) }}</option>
        @endforeach
    </select>
    <select name="target_board_id" aria-label="{{ __('front.forum.move_target') }}">
        <option value="">{{ __('front.forum.move_target') }}</option>
        @foreach ($bulkTargets as $targetId => $targetName)
            <option value="{{ $targetId }}">{{ $targetName }}</option>
        @endforeach
    </select>
    <input type="text" name="reason" maxlength="255" placeholder="{{ __('front.forum.reason') }}" aria-label="{{ __('front.forum.reason') }}">
    <button class="jf-forum-btn jf-forum-btn--sm" type="submit">{{ __('front.forum.submit') }}</button>
    <span class="jf-forum-meta">{{ __('forum_play.bulk_hint', ['n' => ForumBulkModeration::LIMIT]) }}</span>
</form>
