<section class="jf-m-card jf-m-forum-reply" id="reply">
    <h2>{{ __('front.forum.reply') }}</h2>
    <form class="jf-m-form" method="post" action="{{ route('front.forum.reply', ['id' => $thread->id]) }}" enctype="multipart/form-data" data-forum-reply>
        @csrf
        <input type="hidden" name="quote_id" value="{{ old('quote_id') }}">
        <p class="jf-m-forum-quoting" data-forum-quoting hidden>
            <span>{{ __('front.forum.quoting') }} <b></b></span>
            <button type="button" data-forum-unquote>{{ __('front.forum.cancel') }}</button>
        </p>
        <textarea name="body" rows="5" maxlength="20000" required aria-label="{{ __('front.forum.reply') }}" placeholder="{{ __('front.forum.reply_placeholder') }}">{{ old('body') }}</textarea>
        @include('front.forum.partials.upload')
        @includeIf('front.forum.content.reply-fields', ['post' => null])
        <x-m::button variant="primary" block>{{ __('front.forum.submit_reply') }}</x-m::button>
    </form>
</section>
