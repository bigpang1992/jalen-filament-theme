<div class="jf-m-starter-pv jf-m-starter-tone--corp jf-m-starter-corp" data-preview="official-corp">
    <header class="jf-m-starter-pv__nav">
        <strong class="jf-m-starter-pv__brand"><i aria-hidden="true"></i>{{ $brand }}</strong>
        <nav class="jf-m-starter-pv__links" aria-label="{{ __('front.templates.preview_nav') }}">
            @foreach ($nav as $item)
                <span>{{ $item }}</span>
            @endforeach
        </nav>
    </header>

    <section class="jf-m-starter-corp__hero">
        <h2>{{ $p['headline'] ?? $template['title'] }}</h2>
        @if (! empty($p['lead']))
            <p>{{ $p['lead'] }}</p>
        @endif
    </section>

    <section class="jf-m-starter-pv__section">
        <h3>{{ $p['about_title'] ?? __('front.cms.about_block') }}</h3>
        <p class="jf-m-kicker">{{ $p['about_kicker'] ?? __('front.cms.since') }}</p>
        <p class="jf-m-starter-corp__claim">{{ $p['about_claim'] ?? '' }}</p>
        <p class="jf-m-lead">{{ $p['about_text'] ?? '' }}</p>
        <span class="jf-m-btn jf-m-btn--primary">{{ $explore }}<x-m::icon name="next" size="16" /></span>
    </section>

    @if ($stats !== [])
        <section class="jf-m-starter-pv__stats" aria-label="{{ __('front.templates.preview_stats') }}">
            @foreach ($stats as $stat)
                <div class="jf-m-stat">
                    <strong>{{ $stat['value'] ?? '' }}</strong>
                    <span>{{ $stat['label'] ?? '' }}</span>
                </div>
            @endforeach
        </section>
    @endif

    <section class="jf-m-starter-pv__section">
        <h3>{{ $p['products_title'] ?? $p['section_title'] ?? __('front.cms.products') }}</h3>
        <div class="jf-m-grid">
            @foreach (($products !== [] ? $products : ($p['blocks'] ?? [])) as $i => $item)
                <article class="jf-m-starter-corp__cat jf-m-starter-corp__cat--{{ $i % 5 }}">
                    <strong>{{ $item['title'] ?? '' }}</strong>
                    <p>{{ $item['text'] ?? '' }}</p>
                </article>
            @endforeach
        </div>
    </section>

    <section class="jf-m-starter-corp__sustain">
        <h3>{{ $p['cases_title'] ?? __('front.cms.sustainability') }}</h3>
        <p>{{ $p['sustain_slogan'] ?? '' }}</p>
        <span class="jf-m-btn jf-m-btn--primary">{{ $explore }}<x-m::icon name="next" size="16" /></span>
    </section>

    @if ($news !== [])
        <section class="jf-m-starter-pv__section">
            <div class="jf-m-between">
                <h3>{{ $p['news_title'] ?? __('front.cms.news') }}</h3>
                <span class="jf-m-starter-pv__pill">{{ $explore }}</span>
            </div>
            @foreach ($news as $i => $item)
                <article class="jf-m-starter-corp__news{{ $i === 1 ? ' is-gold' : '' }}">
                    <time>{{ $item['date'] ?? '' }}</time>
                    <h4>{{ $item['title'] ?? '' }}</h4>
                    <p>{{ $item['text'] ?? '' }}</p>
                </article>
            @endforeach
        </section>
    @endif

    <section class="jf-m-starter-pv__cta">
        <h3>{{ $p['contact_title'] ?? __('front.cms.contact') }}</h3>
        <p class="jf-m-starter-corp__claim">{{ $p['contact_claim'] ?? ($p['about_claim'] ?? '') }}</p>
        <p>{{ $p['contact_text'] ?? '' }}</p>
    </section>
</div>
