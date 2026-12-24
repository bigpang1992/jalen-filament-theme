<x-filament-panels::page>
    <div class="jalen-security">
        <div class="jalen-security__summary">
            @foreach ($this->switchRows() as $row)
                <div class="jalen-security__chip is-{{ $row['tone'] }}">
                    <span class="jalen-security__chip-label">{{ $row['label'] }}</span>
                    <strong class="jalen-security__chip-value">{{ $row['value'] }}</strong>
                </div>
            @endforeach
        </div>

        <div class="jalen-security__grid">
            <x-filament::section
                compact
                :heading="__('jalen-filament-theme::foundation.security.limits_heading')"
                :description="__('jalen-filament-theme::foundation.security.limits_desc')"
            >
                <div class="jalen-data-table jalen-security__limits">
                    <table>
                        <tbody>
                            @foreach ($this->limitRows() as $row)
                                <tr>
                                    <th>{{ $row['label'] }}</th>
                                    <td>{{ $row['value'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-filament::section>

            <x-filament::section
                compact
                :heading="__('jalen-filament-theme::foundation.security.access_heading')"
                :description="__('jalen-filament-theme::foundation.security.access_desc')"
            >
                <div class="jalen-data-table jalen-security__switches">
                    <table>
                        <tbody>
                            @foreach ($this->switchRows() as $row)
                                <tr>
                                    <th>{{ $row['label'] }}</th>
                                    <td>
                                        <span class="jalen-security__state is-{{ $row['tone'] }}">{{ $row['value'] }}</span>
                                        @if ($row['note'] !== '')
                                            <span class="jalen-security__note">{{ $row['note'] }}</span>
                                        @endif
                                        @if ($row['lines'] !== [])
                                            <ul class="jalen-security__ips">
                                                @foreach ($row['lines'] as $line)
                                                    <li><code>{{ $line }}</code></li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        </div>

        <x-filament::section
            compact
            :heading="__('jalen-filament-theme::foundation.security.audit_heading')"
            :description="__('jalen-filament-theme::foundation.security.audit_desc')"
        >
            @if ($this->auditEntries() === [])
                <p class="jalen-data-table__empty">{{ __('jalen-filament-theme::foundation.security.audit_empty') }}</p>
            @else
                <div class="jalen-data-table jalen-security__audit">
                    <table>
                        <thead>
                            <tr>
                                <th>{{ __('jalen-filament-theme::foundation.security.audit_col_time') }}</th>
                                <th>{{ __('jalen-filament-theme::foundation.security.audit_col_event') }}</th>
                                <th>{{ __('jalen-filament-theme::foundation.security.audit_col_detail') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($this->auditEntries() as $entry)
                                <tr>
                                    <td class="jalen-security__time">{{ $entry['time'] }}</td>
                                    <td><code>{{ $entry['event'] }}</code></td>
                                    <td>{{ $entry['detail'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>
