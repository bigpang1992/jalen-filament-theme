@if (! $thread && \App\Support\Forum\Content\ForumDrafts::limit() > 0)
    <button class="jf-forum-btn jf-forum-btn--ghost" type="submit" formaction="{{ route('front.forum.drafts.store') }}" formnovalidate>{{ __('forum_content.save_draft') }}</button>
    <a class="jf-forum-link" href="{{ route('front.forum.my.drafts') }}">{{ __('forum_content.my_drafts') }}</a>
@endif
