<section class="jf-forum-panel jf-forum-paywall jf-forum-readlock">
    <h2>{{ __('forum_content.read_locked_title') }}</h2>
    <p>{{ __('forum_content.read_locked_lead', ['n' => (int) $thread->read_exp]) }}</p>
    <p class="jf-forum-paywall__price">{{ (int) $thread->read_exp }}</p>
    @if ($profile)
        <p class="jf-forum-meta">{{ __('forum_content.read_locked_current', ['n' => (int) $profile->exp, 'gap' => max(0, (int) $thread->read_exp - (int) $profile->exp)]) }}</p>
    @else
        <a class="jf-forum-btn" href="{{ route('front.shop.login') }}">{{ __('forum_content.login_to_read') }}</a>
    @endif
</section>
