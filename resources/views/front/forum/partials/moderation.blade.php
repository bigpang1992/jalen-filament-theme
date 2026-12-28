<details class="jf-forum-mod" @if (! $thread->isPublished()) open @endif>
    <summary>{{ __('front.forum.moderate') }}</summary>
    <form class="jf-forum-form jf-forum-mod__form" method="post" action="{{ route('front.forum.moderate.thread', ['id' => $thread->id]) }}">
        @csrf
        <select name="action" aria-label="{{ __('front.forum.moderate') }}">
            @php
                $modActions = $thread->isPublished()
                    ? [$thread->is_sticky ? 'unsticky' : 'sticky', $thread->is_digest ? 'undigest' : 'digest', $thread->is_closed ? 'open' : 'close', 'reject', 'delete']
                    : ['approve', 'reject', 'delete'];
                if ($moveTargets !== []) {
                    $modActions[] = 'move';
                }
            @endphp
            @foreach ($modActions as $modAction)
                <option value="{{ $modAction }}">{{ __('front.forum.mod_'.$modAction) }}</option>
            @endforeach
        </select>
        @if ($moveTargets !== [])
            <select name="target_board_id" aria-label="{{ __('front.forum.mod_move') }}">
                <option value="">{{ __('front.forum.move_target') }}</option>
                @foreach ($moveTargets as $targetId => $targetName)
                    <option value="{{ $targetId }}">{{ $targetName }}</option>
                @endforeach
            </select>
        @endif
        <input type="text" name="reason" maxlength="255" placeholder="{{ __('front.forum.reason') }}" aria-label="{{ __('front.forum.reason') }}">
        <button class="jf-forum-btn jf-forum-btn--sm" type="submit">{{ __('front.forum.submit') }}</button>
    </form>
</details>
