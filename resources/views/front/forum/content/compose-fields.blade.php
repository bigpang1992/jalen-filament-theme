@php
    use App\Support\Forum\Content\ForumContentView;
    use App\Support\Forum\Content\ForumTags;
    use App\Support\Forum\ForumSettings;

    $tagLimit = ForumTags::limit();
    $readExp = (int) ($contentReadExp ?? 0);
@endphp
@if ($draft ?? null)
    <input type="hidden" name="draft_id" value="{{ $draft->id }}">
@endif
@if (ForumSettings::bool('hide_enabled'))
    <small class="jf-forum-meta">{{ __('forum_content.hide_hint') }}</small>
@endif
<div class="jf-forum-row">
    @if ($tagLimit > 0)
        <label class="jf-forum-field">
            <span>{{ __('forum_content.tags') }}</span>
            <input type="text" name="tags" maxlength="800" value="{{ ForumContentView::oldText('tags', $contentTags ?? '') }}" placeholder="{{ __('forum_content.tags_placeholder') }}">
            <small class="jf-forum-meta">{{ __('forum_content.tags_hint', ['n' => $tagLimit]) }}</small>
        </label>
    @endif
    @if (ForumSettings::bool('read_exp_enabled'))
        <label class="jf-forum-field">
            <span>{{ __('forum_content.read_exp') }}</span>
            <input type="number" name="read_exp" min="0" max="{{ max((int) $profile->exp, $readExp) }}" value="{{ ForumContentView::oldText('read_exp', $readExp > 0 ? (string) $readExp : '') }}" placeholder="0">
            <small class="jf-forum-meta">{{ __('forum_content.read_exp_hint', ['n' => (int) $profile->exp]) }}</small>
        </label>
    @elseif ($readExp > 0 && $thread)
        <label class="jf-forum-field">
            <span>{{ __('forum_content.read_exp') }}</span>
            <select name="read_exp">
                <option value="{{ $readExp }}">{{ $readExp }}</option>
                <option value="0">{{ __('forum_content.read_exp_clear') }}</option>
            </select>
        </label>
    @endif
</div>
@include('front.forum.content.attachment-fields', ['attachProfile' => $profile, 'existingFiles' => $contentAttachments ?? collect()])
