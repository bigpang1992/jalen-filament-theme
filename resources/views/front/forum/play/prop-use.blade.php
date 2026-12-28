@php
    use App\Enums\Forum\ForumHighlightColor;
    use App\Enums\Forum\ForumPropAction;
    use App\Enums\Forum\ForumPropTarget;
    use App\Support\Forum\Play\Props\PropEffects;
    use App\Support\Forum\Play\Props\PropToken;
    $useProp = $item->prop;
    $useTarget = PropEffects::of($useProp)->target();
    $fixedThread = $fixedThread ?? null;
@endphp
<form class="jf-forum-form jf-forum-play-inline" method="post" action="{{ route('front.forum.props.use', ['id' => $useProp->id]) }}" data-forum-confirm="{{ __('forum_play.confirm_use', ['name' => $useProp->label()]) }}">
    @csrf
    <input type="hidden" name="token" value="{{ PropToken::issue((int) $profile->customer_id, ForumPropAction::Use, (int) $useProp->id) }}">
    @if ($useTarget->needsThread())
        @if ($fixedThread)
            <input type="hidden" name="thread_id" value="{{ $fixedThread->id }}">
        @else
            <select name="thread_id" required aria-label="{{ __('forum_play.choose_thread') }}">
                <option value="">{{ __('forum_play.choose_thread') }}</option>
                @foreach ($threads as $threadId => $threadTitle)
                    <option value="{{ $threadId }}">{{ $threadTitle }}</option>
                @endforeach
            </select>
        @endif
    @endif
    @if ($useTarget === ForumPropTarget::ThreadColor)
        <select name="color" required aria-label="{{ __('forum_play.color') }}">
            @foreach (ForumHighlightColor::cases() as $color)
                <option value="{{ $color->value }}">{{ $color->label() }}</option>
            @endforeach
        </select>
    @elseif ($useTarget === ForumPropTarget::Username)
        <input type="text" name="username" required minlength="2" maxlength="20" placeholder="{{ __('forum_play.new_username') }}" aria-label="{{ __('forum_play.new_username') }}">
    @endif
    <button class="jf-forum-btn jf-forum-btn--sm" type="submit">{{ $fixedThread ? $useProp->label().' ×'.$item->qty : __('forum_play.use') }}</button>
</form>
