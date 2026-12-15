<x-filament-panels::page>
    <div style="display: grid; gap: 1rem;">
        <x-filament::section
            :heading="__('jalen-filament-theme::foundation.security.limits_heading')"
            :description="__('jalen-filament-theme::foundation.security.limits_desc')"
        >
            <dl style="margin: 0;">
                @foreach ($this->limitRows() as $row)
                    <div style="display: flex; justify-content: space-between; gap: 1rem; padding: 0.4rem 0; border-bottom: 1px solid color-mix(in srgb, currentColor 12%, transparent);">
                        <dt>{{ $row['label'] }}</dt>
                        <dd style="margin: 0; font-variant-numeric: tabular-nums;">{{ $row['value'] }}</dd>
                    </div>
                @endforeach
            </dl>
        </x-filament::section>

        <x-filament::section
            :heading="__('jalen-filament-theme::foundation.security.access_heading')"
            :description="__('jalen-filament-theme::foundation.security.access_desc')"
        >
            <dl style="margin: 0;">
                @foreach ($this->switchRows() as $row)
                    <div style="padding: 0.4rem 0; border-bottom: 1px solid color-mix(in srgb, currentColor 12%, transparent);">
                        <div style="display: flex; justify-content: space-between; gap: 1rem;">
                            <dt>{{ $row['label'] }}</dt>
                            <dd style="margin: 0; text-align: right;">{{ $row['value'] }}</dd>
                        </div>
                        @if ($row['lines'] !== [])
                            <ul style="margin: 0.35rem 0 0; padding-left: 1.1rem; font-size: 0.875rem;">
                                @foreach ($row['lines'] as $line)
                                    <li><code>{{ $line }}</code></li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endforeach
            </dl>
        </x-filament::section>

        <x-filament::section
            :heading="__('jalen-filament-theme::foundation.security.audit_heading')"
            :description="__('jalen-filament-theme::foundation.security.audit_desc')"
        >
            @if ($this->auditLines() === [])
                <p style="margin: 0;">{{ __('jalen-filament-theme::foundation.security.audit_empty') }}</p>
            @else
                <pre style="margin: 0; max-height: 24rem; overflow: auto; white-space: pre-wrap; word-break: break-all; font-size: 0.75rem; line-height: 1.45;">@foreach ($this->auditLines() as $line)
{{ $line }}
@endforeach</pre>
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>
