@extends('front.mobile.layouts.app')

@section('content')
<section class="jf-m-hero">
    <h1>{{ $heroTitle }}</h1>
    <p class="jf-m-lead">{{ $heroLead }}</p>
    <ol class="jf-m-starter-steps jf-m-starter-steps--plain" aria-label="{{ __('front.templates.steps_label') }}">
        <li><span>{{ __('front.templates.step_1') }}</span></li>
        <li><span>{{ __('front.templates.step_2') }}</span></li>
        <li><span class="jf-m-starter-inline">{!! __('front.templates.step_3', [
            'ai' => '<a href="'.e(route('front.ai')).'">'.e(__('front.templates.step_3_link')).'</a>',
        ]) !!}</span></li>
    </ol>
</section>

<x-m::page class="jf-m-starter">
    @if (count($groups) > 1)
        <x-m::chips :label="__('front_mobile_content.template_groups')">
            @foreach ($groups as $industry => $items)
                <a href="#jf-ind-{{ $loop->index }}">{{ $industry }}</a>
            @endforeach
        </x-m::chips>
    @endif

    @forelse ($groups as $industry => $items)
        <section class="jf-m-section" id="jf-ind-{{ $loop->index }}" aria-labelledby="jf-ind-title-{{ $loop->index }}">
            <div class="jf-m-section__head">
                <h2 id="jf-ind-title-{{ $loop->index }}">{{ $industry }}</h2>
                <x-m::badge tone="muted">{{ __('front.templates.style_count', ['count' => count($items)]) }}</x-m::badge>
            </div>
            <div class="jf-m-stack">
                @foreach ($items as $item)
                    @php
                        $p = $item['preview'] ?? [];
                        $headline = $p['headline'] ?? $item['title'];
                        $thumbBlocks = array_slice(is_array($p['blocks'] ?? null) ? $p['blocks'] : [], 0, 3);
                        $tone = ($item['slug'] ?? '') === 'official-corp' ? 'corp' : $item['accent'];
                    @endphp
                    <a class="jf-m-starter-tpl" href="{{ route('front.templates.show', $item['slug']) }}">
                        <div class="jf-m-starter-thumb jf-m-starter-tone--{{ $tone }} jf-m-starter-thumb--{{ $item['layout'] }}" aria-hidden="true">
                            <i></i>
                            <strong>{{ \Illuminate\Support\Str::limit($headline, 22) }}</strong>
                            <span>{{ \Illuminate\Support\Str::limit($p['lead'] ?? $item['summary'], 36) }}</span>
                            @foreach ($thumbBlocks as $block)
                                <em>{{ \Illuminate\Support\Str::limit($block['title'] ?? '', 8) }}</em>
                            @endforeach
                        </div>
                        <div class="jf-m-starter-tpl__body">
                            <x-m::badge>{{ $item['style'] }}</x-m::badge>
                            <h3>{{ $item['title'] }}</h3>
                            <p>{{ $item['summary'] }}</p>
                            <ul class="jf-m-starter-tags">
                                @foreach ($item['tags'] as $tag)
                                    <li>{{ $tag }}</li>
                                @endforeach
                            </ul>
                            <span class="jf-m-link jf-m-starter-go">{{ __('front.templates.open_preview') }}<x-m::icon name="next" size="16" /></span>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @empty
        <x-m::empty :message="__('front.cms.empty')" />
    @endforelse
</x-m::page>
@endsection
