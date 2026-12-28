<x-m::chips :label="$filterTitle" wrap class="jf-m-shop-options">
    @foreach ($filterOptions as $option)
        <a class="{{ $option['active'] ? 'is-active' : '' }}" href="{{ $option['url'] }}" @if ($option['active']) aria-current="true" @endif>{{ $option['label'] }}</a>
    @endforeach
</x-m::chips>
