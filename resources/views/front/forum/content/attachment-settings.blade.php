<details class="jf-forum-file-settings">
    <summary class="jf-forum-link">{{ __('forum_common.attachment_edit') }}</summary>
    <form class="jf-forum-form" method="post" action="{{ route('front.forum.attachments.update', ['id' => $file->id]) }}">
        @csrf
        <label class="jf-forum-field">
            <span>{{ __('forum_content.attachment_cost') }}</span>
            <input type="number" name="credit_cost" min="0" max="{{ max($content['fileCostCap'], $file->credit_cost) }}" value="{{ $file->credit_cost }}" required>
        </label>
        <label class="jf-forum-field">
            <span>{{ __('forum_content.attachment_min_exp') }}</span>
            <input type="number" name="min_exp" min="0" max="{{ max($content['fileExpCap'], $file->min_exp) }}" value="{{ $file->min_exp }}" required>
        </label>
        <small class="jf-forum-meta">{{ __('forum_common.attachment_edit_hint') }}</small>
        <button class="jf-forum-btn jf-forum-btn--sm" type="submit">{{ __('front.forum.submit') }}</button>
    </form>
</details>
