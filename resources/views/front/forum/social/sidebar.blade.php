@if (\App\Support\Forum\Social\ForumSocialMembers::canBrowse($profile ?? null))
    @php $socialOnline = \App\Support\Forum\Social\ForumPresence::sidebar(); @endphp
    <section class="jf-forum-panel jf-forum-social-sidebar">
        <header class="jf-forum-panel__head">
            <h2>{{ __('forum_social.online') }} <span class="jf-forum-meta">{{ $socialOnline['total'] }}</span></h2>
            <a class="jf-forum-link" href="{{ route('front.forum.online') }}">{{ __('forum_social.view_all') }}</a>
        </header>
        @if ($socialOnline['members']->isEmpty())
            <p class="jf-forum-empty">{{ __('forum_social.empty_online') }}</p>
        @else
            <ul class="jf-forum-social-people">
                @foreach ($socialOnline['members'] as $socialMember)
                    <li>
                        <a href="{{ route('front.forum.user', ['id' => $socialMember->customer_id]) }}">
                            <span class="jf-forum-avatar jf-forum-avatar--sm jf-forum-social-online" aria-hidden="true">{{ \App\Support\Forum\ForumLayout::initial($socialMember->username) }}</span>
                            <span>{{ $socialMember->username }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
@endif
