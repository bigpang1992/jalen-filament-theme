@php
    $anchored = array_filter($items, static fn (array $item): bool => $item['anchor'] !== null);
    $unanchored = array_filter($items, static fn (array $item): bool => $item['anchor'] === null);
    $count = count($items);
    $showUnanchoredAlerts = $items !== [] && $anchored === [];
    $showSummary = $anchored !== [] && ($count >= 2 || $unanchored !== [] || $hint !== null);
    $singleAnchored = $count === 1 && $anchored !== [] && ! $showSummary ? $items[0] : null;
@endphp
@if ($flashes !== [] || $showUnanchoredAlerts || $showSummary)
<div class="jf-feedback{{ $wide ? ' jf-feedback--wide' : '' }}" data-jf-feedback>
    @foreach ($flashes as $flash)
        @include('front.partials.alert', ['type' => $flash['type'], 'message' => $flash['message']])
    @endforeach
    @if ($showUnanchoredAlerts)
        @foreach ($items as $item)
            @include('front.partials.alert', ['type' => 'error', 'message' => $item['message']])
        @endforeach
    @elseif ($showSummary)
        <div class="jf-alert jf-alert--error jf-alert--summary" role="alert" data-jf-alert="error" data-jf-summary tabindex="-1">
            @include('front.partials.feedback-icon', ['type' => 'error'])
            <div class="jf-alert__body">
                <p class="jf-alert__text jf-alert__title">{{ $count === 1 ? __('front_feedback.ui.summary_one') : __('front_feedback.ui.summary', ['count' => $count]) }}</p>
                @if ($hint)
                    <p class="jf-alert__text">{{ $hint }}</p>
                @endif
                <ul class="jf-alert__list">
                    @foreach ($items as $item)
                        <li>
                            @if ($item['anchor'])
                                <a href="#{{ $item['anchor'] }}" data-jf-jump>{{ $item['message'] }}</a>
                            @else
                                {{ $item['message'] }}
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
            <button class="jf-alert__close" type="button" data-jf-dismiss aria-label="{{ __('front_feedback.ui.close') }}" hidden>
                <svg viewBox="0 0 16 16" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="m4 4 8 8M12 4l-8 8"/></svg>
            </button>
        </div>
    @endif
</div>
@endif
@if ($singleAnchored)
<p class="jf-skip" role="alert" data-jf-live-error="{{ $singleAnchored['anchor'] }}">{{ $singleAnchored['message'] }}</p>
@endif
