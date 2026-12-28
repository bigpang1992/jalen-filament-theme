@php
    use App\Enums\Forum\ForumAttachmentType;
    use App\Support\Forum\Content\ForumAttachments;
    use App\Support\Forum\Content\ForumContentView;
    use App\Support\Forum\ForumSettings;

    $attachable = ForumAttachments::canAttach($attachProfile);
    $existingFiles = $existingFiles ?? collect();
    $removedFiles = array_map('intval', array_filter((array) old('remove_attachments', []), 'is_scalar'));
    $maxCost = ForumSettings::int('attachment_max_cost');
@endphp
@if ($attachable || $existingFiles->isNotEmpty())
    <details class="jf-forum-attach-box" @if ($existingFiles->isNotEmpty() || $errors->has('attachments*')) open @endif>
        <summary>{{ __('forum_content.attachments') }}@if ($existingFiles->isNotEmpty()) ({{ $existingFiles->count() }})@endif</summary>
        <div class="jf-forum-attach-box__body">
            @if ($existingFiles->isNotEmpty())
                <ul class="jf-forum-attach-existing">
                    @foreach ($existingFiles as $file)
                        <li>
                            <label>
                                <input type="checkbox" name="remove_attachments[]" value="{{ $file->id }}" @checked(in_array((int) $file->id, $removedFiles, true))>
                                <span>{{ __('forum_content.remove_attachment', ['name' => $file->name]) }}</span>
                            </label>
                        </li>
                    @endforeach
                </ul>
            @endif
            @if ($attachable)
                <label class="jf-forum-upload">
                    <span>{{ __('forum_content.upload_attachments') }}</span>
                    <input type="file" name="attachments[]" accept="{{ ForumAttachmentType::accept() }}" multiple>
                    <small class="jf-forum-meta">{{ __('forum_content.attachment_hint', ['count' => ForumSettings::int('attachment_max_files'), 'size' => ForumSettings::int('attachment_max_kb'), 'types' => implode(', ', ForumAttachmentType::extensions())]) }}</small>
                </label>
                <div class="jf-forum-row">
                    @if ($maxCost > 0)
                        <label class="jf-forum-field">
                            <span>{{ __('forum_content.attachment_cost') }}</span>
                            <input type="number" name="attachment_cost" min="0" max="{{ $maxCost }}" value="{{ ForumContentView::oldText('attachment_cost') }}" placeholder="0">
                            <small class="jf-forum-meta">{{ __('forum_content.attachment_cost_hint', ['n' => $maxCost]) }}</small>
                        </label>
                    @endif
                    <label class="jf-forum-field">
                        <span>{{ __('forum_content.attachment_min_exp') }}</span>
                        <input type="number" name="attachment_min_exp" min="0" max="{{ (int) $attachProfile->exp }}" value="{{ ForumContentView::oldText('attachment_min_exp') }}" placeholder="0">
                        <small class="jf-forum-meta">{{ __('forum_content.attachment_min_exp_hint', ['n' => (int) $attachProfile->exp]) }}</small>
                    </label>
                </div>
            @endif
        </div>
    </details>
@endif
