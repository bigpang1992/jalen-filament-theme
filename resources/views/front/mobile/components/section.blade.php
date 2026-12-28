@props(['title' => null, 'more' => null, 'moreLabel' => null, 'lead' => null])
<section {{ $attributes->class('jf-m-section') }}>
    @if ($title || $more)
        <div class="jf-m-section__head">
            @if ($title)<h2>{{ $title }}</h2>@endif
            @if ($more)
                <a class="jf-m-more" href="{{ $more }}">{{ $moreLabel ?? __('front_mobile.view_all') }}<x-m::icon name="next" size="16" /></a>
            @endif
        </div>
    @endif
    @if ($lead)<p class="jf-m-lead">{{ $lead }}</p>@endif
    {{ $slot }}
</section>
