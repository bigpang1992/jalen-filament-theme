@php
    $postFiles = ($content['attachments'] ?? collect())->get((int) $post->id, collect());
    $acquiredFiles = $content['acquired'] ?? [];
@endphp
@if ($postFiles->isNotEmpty())
    <section class="jf-forum-files" aria-label="{{ __('forum_content.attachments') }}">
        <p class="jf-forum-kicker">{{ __('forum_content.attachments') }}</p>
        <ul>
            @foreach ($postFiles as $file)
                @php
                    $privileged = $profile && ($mine || $isModerator);
                    $acquired = in_array((int) $file->id, $acquiredFiles, true);
                    $expShort = $profile && ! $privileged && ! $acquired && (int) $profile->exp < $file->min_exp;
                    $charge = ! $privileged && ! $acquired && $file->credit_cost > 0;
                @endphp
                <li class="jf-forum-file">
                    <div class="jf-forum-file__info">
                        <span class="jf-forum-strong">{{ $file->name }}</span>
                        <span class="jf-forum-meta">
                            {{ $file->sizeLabel() }}
                            · {{ __('forum_content.downloads', ['n' => $file->downloads]) }}
                            @if ($file->min_exp > 0) · {{ __('forum_content.file_min_exp', ['n' => $file->min_exp]) }}@endif
                            @if ($file->credit_cost > 0) · {{ __('forum_content.file_cost', ['n' => $file->credit_cost]) }}@endif
                        </span>
                        @if ($privileged && isset($content['fileExpCap']))
                            @include('front.forum.content.attachment-settings')
                        @endif
                    </div>
                    @if (! $profile)
                        <a class="jf-forum-btn jf-forum-btn--sm jf-forum-btn--ghost" href="{{ route('front.shop.login') }}">{{ __('forum_content.login_to_download') }}</a>
                    @elseif ($expShort)
                        <span class="jf-forum-btn jf-forum-btn--sm jf-forum-btn--ghost is-disabled">{{ __('forum_content.exp_short') }}</span>
                    @else
                        <form method="post" action="{{ route('front.forum.attachments.download', ['id' => $file->id]) }}" @if ($charge) data-forum-confirm="{{ __('forum_content.confirm_download', ['n' => $file->credit_cost]) }}" @endif>
                            @csrf
                            <input type="hidden" name="expected_cost" value="{{ $charge ? $file->credit_cost : 0 }}">
                            <button class="jf-forum-btn jf-forum-btn--sm" type="submit">{{ $charge ? __('forum_content.buy_download', ['n' => $file->credit_cost]) : __('forum_content.download') }}</button>
                        </form>
                    @endif
                </li>
            @endforeach
        </ul>
    </section>
@endif
