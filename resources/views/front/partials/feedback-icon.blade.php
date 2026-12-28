<svg class="jf-alert__icon" viewBox="0 0 20 20" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    @switch($type)
        @case('success')
            <circle cx="10" cy="10" r="8"/><path d="m6.5 10.2 2.4 2.4 4.6-5"/>
            @break
        @case('warning')
            <path d="M10 2.8 18 16.8H2z"/><path d="M10 8v3.8M10 14.3v.1"/>
            @break
        @case('info')
            <circle cx="10" cy="10" r="8"/><path d="M10 9.2v4.6M10 6.3v.1"/>
            @break
        @default
            <circle cx="10" cy="10" r="8"/><path d="M10 6v4.8M10 13.8v.1"/>
    @endswitch
</svg>
