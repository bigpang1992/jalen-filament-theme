@if ($canUpload)
    <label class="jf-forum-upload">
        <span>{{ __('front.forum.upload_images') }}</span>
        <input type="file" name="images[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple>
        <small class="jf-forum-meta">{{ __('front.forum.upload_hint', ['count' => \App\Support\Forum\ForumImages::MAX_FILES, 'size' => (int) (\App\Support\Forum\ForumImages::MAX_KB / 1024)]) }}</small>
    </label>
@endif
