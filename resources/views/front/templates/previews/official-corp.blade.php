@php
    /** @var array<string, mixed> $template */
    $p = $template['preview'] ?? [];
    $nav = is_array($p['nav'] ?? null) ? $p['nav'] : [];
    $stats = is_array($p['stats'] ?? null) ? $p['stats'] : [];
    $news = is_array($p['news'] ?? null) ? $p['news'] : [];
    $products = is_array($p['product_categories'] ?? null) && $p['product_categories'] !== []
        ? $p['product_categories']
        : (is_array($p['products'] ?? null) ? $p['products'] : []);
    $brand = (string) ($p['brand'] ?? $template['industry'] ?? __('front.templates.preview_brand'));
    $live = (bool) ($live ?? ($template['live'] ?? false));
    $brand = $live ? (string) (($siteName ?? '') ?: $brand) : $brand;
    $explore = (string) ($p['explore'] ?? __('front.templates.preview_explore'));
    $half = (int) ceil(max(count($nav), 1) / 2);
    $navLeft = array_slice($nav, 0, $half);
    $navRight = array_slice($nav, $half);
@endphp

<div class="jf-corp-preview">
    <header class="jf-corp-preview__nav">
        <nav class="jf-corp-preview__links" aria-label="{{ __('front.templates.preview_nav') }}">
            @foreach ($navLeft as $item)
                <span>{{ $item }}</span>
            @endforeach
        </nav>
        <div class="jf-corp-preview__brand">
            <span class="jf-corp-preview__mark" aria-hidden="true"></span>
            <strong>{{ $brand }}</strong>
        </div>
        <nav class="jf-corp-preview__links jf-corp-preview__links--right">
            @foreach ($navRight as $item)
                <span>{{ $item }}</span>
            @endforeach
        </nav>
    </header>

    <section class="jf-corp-preview__hero">
        <div class="jf-corp-preview__hero-copy">
            <h2>{{ $p['headline'] ?? $template['title'] }}</h2>
            @if (! empty($p['lead']))
                <p>{{ $p['lead'] }}</p>
            @endif
        </div>
    </section>

    <section class="jf-corp-preview__about">
        <div>
            <h3>{{ $p['about_title'] ?? __('front.cms.about_block') }}</h3>
            <p class="jf-corp-preview__kicker">{{ $p['about_kicker'] ?? __('front.cms.since') }}</p>
        </div>
        <div>
            <p class="jf-corp-preview__claim">{{ $p['about_claim'] ?? '' }}</p>
            <p>{{ $p['about_text'] ?? '' }}</p>
            <span class="jf-corp-btn">{{ $explore }} <i aria-hidden="true">›</i></span>
        </div>
    </section>

    @if ($stats !== [])
        <section class="jf-corp-preview__stats" aria-label="{{ __('front.templates.preview_stats') }}">
            @foreach ($stats as $stat)
                <div>
                    <strong>{{ $stat['value'] ?? '' }}</strong>
                    <span>{{ $stat['label'] ?? '' }}</span>
                </div>
            @endforeach
        </section>
    @endif

    <section class="jf-corp-preview__block">
        <h3>{{ $p['products_title'] ?? $p['section_title'] ?? __('front.cms.products') }}</h3>
        <div class="jf-corp-preview__cats">
            @forelse ($products as $i => $item)
                <article class="jf-corp-preview__cat jf-corp-preview__cat--{{ $i % 5 }}">
                    <strong>{{ $item['title'] ?? '' }} ›</strong>
                    <p>{{ $item['text'] ?? '' }}</p>
                </article>
            @empty
                @foreach (($p['blocks'] ?? []) as $i => $block)
                    <article class="jf-corp-preview__cat jf-corp-preview__cat--{{ $i % 5 }}">
                        <strong>{{ $block['title'] ?? '' }} ›</strong>
                        <p>{{ $block['text'] ?? '' }}</p>
                    </article>
                @endforeach
            @endforelse
        </div>
    </section>

    <section class="jf-corp-preview__sustain">
        <div>
            <h3>{{ $p['cases_title'] ?? __('front.cms.sustainability') }}</h3>
            <p>{{ $p['sustain_slogan'] ?? '' }}</p>
        </div>
        <span class="jf-corp-btn">{{ $explore }} <i aria-hidden="true">›</i></span>
    </section>

    @if ($news !== [])
        <section class="jf-corp-preview__block">
            <div class="jf-corp-preview__head">
                <h3>{{ $p['news_title'] ?? __('front.cms.news') }}</h3>
                <span class="jf-corp-btn jf-corp-btn--line">{{ $explore }} <i aria-hidden="true">›</i></span>
            </div>
            <div class="jf-corp-preview__news">
                @foreach ($news as $i => $item)
                    <article class="{{ $i === 1 ? 'is-gold' : '' }}">
                        <time>{{ $item['date'] ?? '' }}</time>
                        <h4>{{ $item['title'] ?? '' }}</h4>
                        <p>{{ $item['text'] ?? '' }}</p>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    <section class="jf-corp-preview__contact">
        <h3>{{ $p['contact_title'] ?? __('front.cms.contact') }}</h3>
        <p class="jf-corp-preview__claim">{{ $p['contact_claim'] ?? ($p['about_claim'] ?? '') }}</p>
        <p>{{ $p['contact_text'] ?? '' }}</p>
    </section>
</div>
