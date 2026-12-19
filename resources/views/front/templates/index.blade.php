@extends('front.layouts.app')

@php
    $kind = \App\Support\SiteKind::current();
    $title = __('front.templates.title');
    $description = __('front.meta.templates_description_'.$kind);
    if ($description === 'front.meta.templates_description_'.$kind) {
        $description = __('front.meta.templates_description');
    }
    $heroTitle = __('front.templates.hero_title_'.$kind);
    $heroLead = __('front.templates.hero_lead_'.$kind, ['count' => count($templates)]);
    if ($heroTitle === 'front.templates.hero_title_'.$kind) {
        $heroTitle = __('front.templates.hero_title');
        $heroLead = __('front.templates.hero_lead', ['count' => count($templates)]);
    }
@endphp

@push('head')
    <link rel="stylesheet" href="{{ asset('css/front-templates.css') }}">
    @if (collect($templates)->contains(fn (array $item): bool => ($item['slug'] ?? '') === 'official-corp'))
        <link rel="stylesheet" href="{{ asset('css/front-corp.css') }}">
    @endif
@endpush

@section('content')
<section class="jf-tpl-hero">
    <div class="jf-container">
        <h1 class="jf-tpl-hero__title">{{ $heroTitle }}</h1>
        <p class="jf-tpl-hero__lead">{{ $heroLead }}</p>
        <ol class="jf-tpl-steps" aria-label="{{ __('front.templates.steps_label') }}">
            <li>{{ __('front.templates.step_1') }}</li>
            <li>{{ __('front.templates.step_2') }}</li>
            <li>{!! __('front.templates.step_3', [
                'ai' => '<a href="'.e(route('front.ai')).'">'.e(__('front.templates.step_3_link')).'</a>',
            ]) !!}</li>
        </ol>
    </div>
</section>

<div class="jf-container jf-tpl-groups">
    @foreach ($groups as $industry => $items)
        <section class="jf-tpl-group" aria-labelledby="jf-ind-{{ $loop->index }}">
            <div class="jf-tpl-group__head">
                <h2 class="jf-tpl-group__title" id="jf-ind-{{ $loop->index }}">{{ $industry }}</h2>
                <span class="jf-tpl-group__count">{{ __('front.templates.style_count', ['count' => count($items)]) }}</span>
            </div>
            <div class="jf-tpl-grid">
                @foreach ($items as $item)
                    @php
                        $p = $item['preview'] ?? [];
                        $headline = $p['headline'] ?? $item['title'];
                        $thumbBlocks = array_slice(is_array($p['blocks'] ?? null) ? $p['blocks'] : [], 0, 3);
                    @endphp
                    <a class="jf-tpl-card" href="{{ route('front.templates.show', $item['slug']) }}">
                        <div
                            class="jf-tpl-card__thumb jf-tpl-card__thumb--{{ $item['accent'] }} jf-tpl-card__thumb--{{ $item['layout'] }}{{ ($item['slug'] ?? '') === 'official-corp' ? ' jf-tpl-card__thumb--corp' : '' }}"
                            aria-hidden="true"
                        >
                            <div class="jf-tpl-card__thumb-chrome">
                                <span></span><span></span><span></span>
                            </div>
                            <div class="jf-tpl-card__thumb-body">
                                <div class="jf-tpl-card__thumb-nav">
                                    <em></em>
                                    <i></i><i></i><i></i>
                                </div>
                                <div class="jf-tpl-card__thumb-hero">
                                    <strong>{{ \Illuminate\Support\Str::limit($headline, 22) }}</strong>
                                    <span>{{ \Illuminate\Support\Str::limit($p['lead'] ?? $item['summary'], 36) }}</span>
                                </div>
                                <div class="jf-tpl-card__thumb-blocks">
                                    @foreach ($thumbBlocks as $block)
                                        <div>
                                            <b></b>
                                            <em>{{ \Illuminate\Support\Str::limit($block['title'] ?? '', 8) }}</em>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        <div class="jf-tpl-card__body">
                            <div class="jf-tpl-card__badges">
                                <span class="jf-tpl-card__badge jf-tpl-card__badge--{{ $item['accent'] }}">{{ $item['style'] }}</span>
                            </div>
                            <h3 class="jf-tpl-card__title">{{ $item['title'] }}</h3>
                            <p class="jf-tpl-card__text">{{ $item['summary'] }}</p>
                            <ul class="jf-tpl-card__tags">
                                @foreach ($item['tags'] as $tag)
                                    <li>{{ $tag }}</li>
                                @endforeach
                            </ul>
                            <span class="jf-tpl-card__go">{{ __('front.templates.open_preview') }}</span>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endforeach
</div>
@endsection
