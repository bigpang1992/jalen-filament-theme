<section class="jf-forum-panel jf-forum-guidebox">
    <header class="jf-forum-panel__head"><h2>{{ __('front.forum.nav_guide') }}</h2></header>
    <nav class="jf-forum-chips" aria-label="{{ __('front.forum.nav_guide') }}">
        @foreach (\App\Support\Forum\Play\ForumGuide::tabs() as $guideTab)
            <a href="{{ route('front.forum.guide', ['tab' => $guideTab->value]) }}">{{ $guideTab->label() }}</a>
        @endforeach
    </nav>
</section>
