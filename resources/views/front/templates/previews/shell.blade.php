@php
    /** @var array<string, mixed> $template */
    $p = $template['preview'] ?? [];
    $layout = $template['layout'] ?? 'hero';
    $tone = $template['tone'] ?? 'teal';
    $blocks = is_array($p['blocks'] ?? null) ? $p['blocks'] : [];
    $nav = is_array($p['nav'] ?? null) ? $p['nav'] : [__('front.templates.preview_home'), __('front.templates.preview_highlights'), __('front.templates.preview_contact')];
    $stats = is_array($p['stats'] ?? null) ? $p['stats'] : [];
    $brand = (string) ($p['brand'] ?? $template['industry'] ?? __('front.templates.preview_brand'));
    $siteName = $siteName ?? config('app.name', 'Jalen');
    $sectionTitle = (string) ($p['section_title'] ?? __('front.templates.preview_why'));
    $sectionLead = (string) ($p['section_lead'] ?? '');
    $ctaBand = (string) ($p['cta_band'] ?? __('front.templates.preview_cta'));
    $quote = $p['quote'] ?? null;
    $visual = (string) ($p['visual'] ?? $layout);
    $live = (bool) ($live ?? ($template['live'] ?? false));
    $brand = $live ? (string) ($siteName ?: $brand) : $brand;
    $kind = \App\Support\SiteKind::current();
    $isOfficial = ($template['layout'] ?? '') === 'official' || $kind === \App\Support\SiteKind::OFFICIAL;
    $news = is_array($p['news'] ?? null) ? $p['news'] : [];
    $cases = is_array($p['cases'] ?? null) ? $p['cases'] : [];
    $products = is_array($p['products'] ?? null) ? $p['products'] : [];
    $ctaHref = $isOfficial && $live ? route('front.cms.contact') : '#jf-landing-form';
    $secondaryHref = $isOfficial && $live ? route('front.about') : route('front.about');
@endphp

<div class="jf-pv jf-pv--{{ $tone }} jf-pv-layout--{{ $layout }}" data-visual="{{ $visual }}">
    {{-- 成品页顶栏 --}}
    <header class="jf-pv-nav">
        <div class="jf-pv-nav__brand">
            <span class="jf-pv-nav__mark" aria-hidden="true"></span>
            <span>{{ $brand }}</span>
        </div>
        <nav class="jf-pv-nav__links" aria-label="{{ __('front.templates.preview_nav') }}">
            @if ($live && $isOfficial)
                @foreach (\App\Support\FrontNav::items() as $item)
                    <a href="{{ $item['url'] }}">{{ $item['label'] }}</a>
                @endforeach
            @else
                @foreach ($nav as $item)
                    @if ($live)
                        <a href="{{ \App\Support\FrontLocale::homeUrl() }}">{{ $item }}</a>
                    @else
                        <span>{{ $item }}</span>
                    @endif
                @endforeach
            @endif
        </nav>
        @if (! empty($p['cta_primary']))
            @if ($live)
                <a class="jf-pv-nav__cta" href="{{ $ctaHref }}">{{ $p['cta_primary'] }}</a>
            @else
                <span class="jf-pv-nav__cta">{{ $p['cta_primary'] }}</span>
            @endif
        @endif
    </header>

    {{-- Hero：按 layout 分流构图 --}}
    <section class="jf-pv-hero">
        <div class="jf-pv-hero__copy">
            @if (! empty($p['kicker']))
                <p class="jf-pv__kicker">{{ $p['kicker'] }}</p>
            @endif
            @if (! empty($p['meta']))
                <p class="jf-pv__meta">{{ $p['meta'] }}</p>
            @endif
            <h2 class="jf-pv__title">{{ $p['headline'] ?? $template['title'] }}</h2>
            <p class="jf-pv__lead">{{ $p['lead'] ?? $template['summary'] }}</p>
            @if (! empty($p['cta_primary']) || ! empty($p['cta_secondary']))
                <div class="jf-pv__actions">
                    @if (! empty($p['cta_primary']))
                        @if ($live)
                            <a class="jf-btn jf-btn--primary" href="{{ $ctaHref }}">{{ $p['cta_primary'] }}</a>
                        @else
                            <span class="jf-btn jf-btn--primary">{{ $p['cta_primary'] }}</span>
                        @endif
                    @endif
                    @if (! empty($p['cta_secondary']))
                        @if ($live)
                            <a class="jf-btn jf-btn--ghost" href="{{ $secondaryHref }}">{{ $p['cta_secondary'] }}</a>
                        @else
                            <span class="jf-btn jf-btn--ghost">{{ $p['cta_secondary'] }}</span>
                        @endif
                    @endif
                </div>
            @endif
        </div>

        @if (! empty($p['hero_image']))
            <div class="jf-pv-hero__visual jf-pv-hero__visual--photo">
                <img src="{{ asset(ltrim((string) $p['hero_image'], '/')) }}" alt="" width="960" height="640" loading="lazy" decoding="async">
            </div>
        @elseif ($layout !== 'split' || $visual === 'split-media')
            <div class="jf-pv-hero__visual jf-pv-hero__visual--{{ $visual }}" aria-hidden="true">
                <div class="jf-pv-hero__panel">
                    <span class="jf-pv-hero__panel-bar"></span>
                    <span class="jf-pv-hero__panel-bar jf-pv-hero__panel-bar--short"></span>
                    <div class="jf-pv-hero__panel-grid">
                        <i></i><i></i><i></i><i></i>
                    </div>
                </div>
            </div>
        @endif
    </section>

    @if ($stats !== [])
        <section class="jf-pv-stats" aria-label="{{ __('front.templates.preview_stats') }}">
            @foreach ($stats as $stat)
                <div>
                    <strong>{{ $stat['value'] ?? '' }}</strong>
                    <span>{{ $stat['label'] ?? '' }}</span>
                </div>
            @endforeach
        </section>
    @endif

    @if ($blocks !== [])
        <section class="jf-pv-section">
            <div class="jf-pv-section__head">
                <h3>{{ $sectionTitle }}</h3>
                @if ($sectionLead !== '')
                    <p>{{ $sectionLead }}</p>
                @endif
            </div>
            <div class="jf-pv__blocks">
                @foreach ($blocks as $block)
                    <article>
                        @if ($layout === 'portfolio')
                            <span class="jf-pv__thumb" aria-hidden="true"></span>
                        @elseif ($layout === 'services' || $layout === 'event')
                            <span class="jf-pv__num">{{ $loop->iteration }}</span>
                        @else
                            <span class="jf-pv__icon" aria-hidden="true"></span>
                        @endif
                        <div>
                            <h4>{{ $block['title'] ?? '' }}</h4>
                            <p>{{ $block['text'] ?? '' }}</p>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    @if (! empty($p['flow']) && is_array($p['flow']))
        <section class="jf-pv-section jf-pv-section--flow">
            <div class="jf-pv-section__head">
                <h3>{{ $p['flow_title'] ?? __('front.templates.preview_flow') }}</h3>
            </div>
            <ul class="jf-pv__flow" aria-label="{{ __('front.templates.preview_flow') }}">
                @foreach ($p['flow'] as $step)
                    <li>
                        <em>{{ $loop->iteration }}</em>
                        <span>{{ $step }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if (! empty($p['about_text']))
        <section class="jf-pv-section jf-pv-section--about">
            <div class="jf-pv-section__head">
                <h3>{{ $p['about_title'] ?? __('front.nav.about') }}</h3>
                <p>{{ $p['about_text'] }}</p>
            </div>
        </section>
    @endif

    @if ($products !== [])
        <section class="jf-pv-section jf-pv-section--products">
            <div class="jf-pv-section__head">
                <h3>{{ $p['products_title'] ?? __('front.cms.products') }}</h3>
            </div>
            <div class="jf-pv__blocks jf-pv__blocks--cases">
                @foreach ($products as $item)
                    <article>
                        <span class="jf-pv__thumb" aria-hidden="true"></span>
                        <div>
                            <h4>{{ $item['title'] ?? '' }}</h4>
                            <p>{{ $item['text'] ?? '' }}</p>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    @if ($news !== [])
        <section class="jf-pv-section jf-pv-section--news">
            <div class="jf-pv-section__head">
                <h3>{{ $p['news_title'] ?? __('front.cms.news') }}</h3>
            </div>
            <div class="jf-pv__blocks jf-pv__blocks--news">
                @foreach ($news as $item)
                    <article>
                        <div>
                            <h4>{{ $item['title'] ?? '' }}</h4>
                            <p>{{ $item['text'] ?? '' }}</p>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    @if ($cases !== [])
        <section class="jf-pv-section jf-pv-section--cases">
            <div class="jf-pv-section__head">
                <h3>{{ $p['cases_title'] ?? __('front.cms.cases') }}</h3>
            </div>
            <div class="jf-pv__blocks jf-pv__blocks--cases">
                @foreach ($cases as $item)
                    <article>
                        <span class="jf-pv__thumb" aria-hidden="true"></span>
                        <div>
                            <h4>{{ $item['title'] ?? '' }}</h4>
                            <p>{{ $item['text'] ?? '' }}</p>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    @if (! empty($p['contact_text']))
        <section class="jf-pv-section jf-pv-section--contact">
            <div class="jf-pv-section__head">
                <h3>{{ $p['contact_title'] ?? __('front.cms.contact') }}</h3>
                <p>{{ $p['contact_text'] }}</p>
            </div>
        </section>
    @endif

    @if (! empty($p['form_title']))
        <section class="jf-pv-form" aria-label="{{ $p['form_title'] }}">
            <h3>{{ $p['form_title'] }}</h3>
            @if (! empty($p['form_hint']))
                <p>{{ $p['form_hint'] }}</p>
            @endif
            <div class="jf-pv-form__fields" aria-hidden="true">
                <span></span><span></span><span></span>
            </div>
        </section>
    @endif

    @if (is_array($quote) && (! empty($quote['text']) || ! empty($quote['name'])))
        <figure class="jf-pv-quote">
            <blockquote>{{ $quote['text'] ?? '' }}</blockquote>
            @if (! empty($quote['name']))
                <figcaption>
                    <strong>{{ $quote['name'] }}</strong>
                    @if (! empty($quote['role']))
                        <span>{{ $quote['role'] }}</span>
                    @endif
                </figcaption>
            @endif
        </figure>
    @endif

    @if (! empty($p['code']))
        <pre class="jf-pv__code" role="text">{{ $p['code'] }}</pre>
    @endif

    <section class="jf-pv-cta">
        <div>
            <h3>{{ $ctaBand }}</h3>
            <p>{{ $live ? $siteName : __('front.templates.preview_built', ['name' => $siteName]) }}</p>
        </div>
        @if (! empty($p['cta_primary']))
            @if ($live)
                <a class="jf-btn jf-btn--primary" href="{{ $ctaHref }}">{{ $p['cta_primary'] }}</a>
            @else
                <span class="jf-btn jf-btn--primary">{{ $p['cta_primary'] }}</span>
            @endif
        @endif
    </section>

    <footer class="jf-pv-foot">
        <span>{{ $brand }}</span>
        <span>{{ $live ? $siteName : __('front.templates.preview_sample_note') }}</span>
    </footer>
</div>
