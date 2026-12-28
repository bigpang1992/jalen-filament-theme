@if ($live)
    <a class="{{ $class }}" href="{{ $href }}">{{ $label }}</a>
@else
    <span class="{{ $class }}">{{ $label }}</span>
@endif
