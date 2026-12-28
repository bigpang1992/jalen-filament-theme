@php
    $newsHeading = $newsHeading ?? 'h3';
    $newsImage = $newsImage ?? null;
@endphp
<a class="jf-m-cms-news" href="{{ route('front.cms.news.show', ['slug' => $newsArticle->slug]) }}">
    <div class="jf-m-cms-news__body">
        <div class="jf-m-cms-meta">
            @if ($newsArticle->t('category'))
                <x-m::badge>{{ $newsArticle->t('category') }}</x-m::badge>
            @endif
            <time datetime="{{ optional($newsArticle->published_at)->toDateString() }}">{{ optional($newsArticle->published_at)->format($corpUi ? 'Y / m / d' : 'Y-m-d') }}</time>
        </div>
        <{{ $newsHeading }}>{{ $newsArticle->t('title') }}</{{ $newsHeading }}>
        @if (($newsExcerpt ?? false) && $newsArticle->t('excerpt'))
            <p class="jf-m-cms-clamp">{{ $newsArticle->t('excerpt') }}</p>
        @endif
    </div>
    @if ($newsImage)
        <img src="{{ $newsImage }}" alt="" loading="lazy" decoding="async">
    @endif
</a>
