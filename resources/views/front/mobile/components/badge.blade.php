@props(['tone' => null])
<span {{ $attributes->class(['jf-m-badge', 'jf-m-badge--'.$tone => $tone !== null]) }}>{{ $slot }}</span>
