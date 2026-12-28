@props(['href', 'title', 'meta' => null, 'image' => null, 'active' => false])
<a href="{{ $href }}" {{ $attributes->class(['jf-m-item', 'is-active' => $active]) }}>
    @if ($image)<img class="jf-m-item__img" src="{{ $image }}" alt="" loading="lazy" decoding="async">@endif
    <span class="jf-m-item__body">
        <span class="jf-m-item__title">{{ $title }}</span>
        @if ($meta)<span class="jf-m-item__meta">{{ $meta }}</span>@endif
        {{ $slot }}
    </span>
    <x-m::icon name="next" size="18" class="jf-m-item__go" />
</a>
