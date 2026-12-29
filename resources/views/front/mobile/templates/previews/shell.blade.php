@php
    $isMeridian = $live && $visual === 'hope';
    $liveCtaHref = ($isMeridian && empty($p['form_title'])) ? route('front.about') : $ctaHref;
    $liveSecondaryHref = ($isMeridian && $blocks !== []) ? '#jf-m-meridian-work' : $secondaryHref;
@endphp
<div class="jf-m-starter-pv jf-m-starter-tone--{{ $tone }} jf-m-starter-pv--{{ $layout }}{{ $live ? ' jf-m-starter-pv--live' : '' }}{{ $isMeridian ? ' jf-m-starter-pv--meridian' : '' }}" data-preview="shell" data-visual="{{ $visual }}">
    @unless ($live)
        <header class="jf-m-starter-pv__nav">
            <div class="jf-m-between">
                <span class="jf-m-starter-pv__brand"><i aria-hidden="true"></i>{{ $brand }}</span>
                @if (! empty($p['cta_primary']))
                    @include('front.mobile.templates.previews.partials-cta', ['href' => $ctaHref, 'label' => $p['cta_primary'], 'class' => 'jf-m-starter-pv__pill'])
                @endif
            </div>
            <nav class="jf-m-starter-pv__links" aria-label="{{ __('front.templates.preview_nav') }}">
                @foreach ($nav as $item)
                    <span>{{ $item }}</span>
                @endforeach
            </nav>
        </header>
    @endunless

    <section class="jf-m-starter-pv__hero">
        @if ($isMeridian)
            <div class="jf-m-meridian-rule" aria-hidden="true"></div>
        @elseif (! empty($p['kicker']))
            <p class="jf-m-kicker">{{ $p['kicker'] }}</p>
        @endif
        @if (! empty($p['meta']))
            <p class="jf-m-muted">{{ $p['meta'] }}</p>
        @endif
        @if ($live)
            <h1 class="jf-m-starter-pv__title">{{ $p['headline'] ?? $template['title'] }}</h1>
        @else
            <h2 class="jf-m-starter-pv__title">{{ $p['headline'] ?? $template['title'] }}</h2>
        @endif
        <p class="jf-m-lead">{{ $p['lead'] ?? $template['summary'] }}</p>
        @if (! empty($p['cta_primary']) || ! empty($p['cta_secondary']))
            <div class="jf-m-row">
                @if (! empty($p['cta_primary']))
                    @include('front.mobile.templates.previews.partials-cta', ['href' => $liveCtaHref, 'label' => $p['cta_primary'], 'class' => 'jf-m-btn jf-m-btn--primary'])
                @endif
                @if (! empty($p['cta_secondary']))
                    @include('front.mobile.templates.previews.partials-cta', ['href' => $liveSecondaryHref, 'label' => $p['cta_secondary'], 'class' => 'jf-m-btn'])
                @endif
            </div>
        @endif

        @if (! empty($p['hero_image']))
            <img class="jf-m-media" src="{{ asset(ltrim((string) $p['hero_image'], '/')) }}" alt="" width="960" height="640" loading="lazy" decoding="async">
        @elseif ($isMeridian)
            <div class="jf-m-meridian-art" aria-hidden="true">
                <img src="{{ asset('images/meridian-hope-hero.svg') }}" alt="" width="800" height="880" decoding="async">
            </div>
        @elseif ($layout !== 'split' || $visual === 'split-media')
            <div class="jf-m-starter-pv__visual jf-m-starter-pv__visual--{{ $visual }}" aria-hidden="true">
                <span></span><span></span>
                <div><i></i><i></i><i></i><i></i></div>
            </div>
        @endif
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

    @if ($blocks !== [])
        <section class="jf-m-starter-pv__section"@if ($isMeridian) id="jf-m-meridian-work"@endif>
            <h3>{{ $sectionTitle }}</h3>
            @if ($sectionLead !== '')
                <p class="jf-m-lead">{{ $sectionLead }}</p>
            @endif
            <div class="jf-m-starter-pv__blocks">
                @foreach ($blocks as $block)
                    <article class="jf-m-starter-pv__block">
                        @if ($isMeridian)
                            <span class="jf-m-meridian-icon" aria-hidden="true">
                                @if ($loop->index === 0)
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="8.5"/><path d="M12 2.5v3M12 18.5v3M2.5 12h3M18.5 12h3"/><circle cx="12" cy="12" r="2.2"/></svg>
                                @elseif ($loop->index === 1)
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="4.5" y="3.5" width="15" height="17" rx="2"/><path d="M8.5 8.5h7M8.5 12.5h7M8.5 16.5h4"/></svg>
                                @else
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="12" r="5"/><circle cx="15" cy="12" r="5"/></svg>
                                @endif
                            </span>
                        @elseif ($layout === 'portfolio')
                            <span class="jf-m-starter-pv__thumb" aria-hidden="true"></span>
                        @elseif ($layout === 'services' || $layout === 'event')
                            <span class="jf-m-starter-pv__num">{{ $loop->iteration }}</span>
                        @else
                            <span class="jf-m-starter-pv__icon" aria-hidden="true"></span>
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
        <section class="jf-m-starter-pv__section">
            <h3>{{ $p['flow_title'] ?? __('front.templates.preview_flow') }}</h3>
            <ol class="jf-m-starter-steps" aria-label="{{ __('front.templates.preview_flow') }}">
                @foreach ($p['flow'] as $step)
                    <li><span>{{ $step }}</span></li>
                @endforeach
            </ol>
        </section>
    @endif

    @if (! empty($p['about_text']))
        <section class="jf-m-starter-pv__section">
            <h3>{{ $p['about_title'] ?? __('front.nav.about') }}</h3>
            <p class="jf-m-lead">{{ $p['about_text'] }}</p>
        </section>
    @endif

    @foreach ([
        ['products', $products, $p['products_title'] ?? __('front.cms.products'), true],
        ['news', $news, $p['news_title'] ?? __('front.cms.news'), false],
        ['cases', $cases, $p['cases_title'] ?? __('front.cms.cases'), true],
    ] as [$group, $rows, $groupTitle, $withThumb])
        @if ($rows !== [])
            <section class="jf-m-starter-pv__section" data-group="{{ $group }}">
                <h3>{{ $groupTitle }}</h3>
                @if ($withThumb)
                    <x-m::carousel class="jf-m-carousel--half" :label="$groupTitle">
                        @foreach ($rows as $item)
                            <article class="jf-m-starter-pv__tile">
                                <span class="jf-m-starter-pv__thumb" aria-hidden="true"></span>
                                <h4>{{ $item['title'] ?? '' }}</h4>
                                <p>{{ $item['text'] ?? '' }}</p>
                            </article>
                        @endforeach
                    </x-m::carousel>
                @else
                    <div class="jf-m-list">
                        @foreach ($rows as $item)
                            <article class="jf-m-starter-pv__row">
                                <h4>{{ $item['title'] ?? '' }}</h4>
                                <p>{{ $item['text'] ?? '' }}</p>
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif
    @endforeach

    @if (! empty($p['contact_text']))
        <section class="jf-m-starter-pv__section">
            <h3>{{ $p['contact_title'] ?? __('front.cms.contact') }}</h3>
            <p class="jf-m-lead">{{ $p['contact_text'] }}</p>
        </section>
    @endif

    @if (! empty($p['form_title']))
        <section class="jf-m-starter-pv__section" @if ($live && ! $isOfficial) id="jf-landing-form" @endif aria-label="{{ $p['form_title'] }}">
            <h3>{{ $p['form_title'] }}</h3>
            @if (! empty($p['form_hint']))
                <p class="jf-m-lead">{{ $p['form_hint'] }}</p>
            @endif
            <div class="jf-m-starter-pv__fields" aria-hidden="true"><span></span><span></span><span></span></div>
        </section>
    @endif

    @if (is_array($quote) && (! empty($quote['text']) || ! empty($quote['name'])))
        <figure class="jf-m-starter-pv__quote">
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
        <pre class="jf-m-starter-code" dir="ltr" role="text">{{ $p['code'] }}</pre>
    @endif

    <section class="jf-m-starter-pv__cta">
        <h3>{{ $ctaBand }}</h3>
        <p>{{ $live ? $siteName : __('front.templates.preview_built', ['name' => $siteName]) }}</p>
        @if (! empty($p['cta_primary']))
            @include('front.mobile.templates.previews.partials-cta', ['href' => $liveCtaHref, 'label' => $p['cta_primary'], 'class' => 'jf-m-btn jf-m-btn--primary jf-m-btn--block'])
        @endif
    </section>

    @unless ($live)
        <footer class="jf-m-starter-pv__foot">
            <span>{{ $brand }}</span>
            <span>{{ __('front.templates.preview_sample_note') }}</span>
        </footer>
    @endunless
</div>
