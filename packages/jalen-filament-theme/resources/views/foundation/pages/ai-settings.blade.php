<x-filament-panels::page>
    <form wire:submit="save" class="jalen-settings-form">
        {{ $this->form }}

        <div class="jalen-form-page-actions">
            <x-filament::button type="submit">
                {{ __('jalen-filament-theme::foundation.ai.save') }}
            </x-filament::button>
        </div>
    </form>

    @php
        $usage = $this->usageSummary();
        $recent = $this->recentUsage();
    @endphp

    <x-filament::section compact :heading="__('jalen-filament-theme::foundation.ai.usage.heading')" :description="__('jalen-filament-theme::foundation.ai.usage.description', $usage)">
        @if ($recent->isEmpty())
            <p class="jalen-data-table__empty">{{ __('jalen-filament-theme::foundation.ai.usage.empty') }}</p>
        @else
            <div class="jalen-data-table">
                <table>
                    <thead>
                        <tr>
                            <th>{{ __('jalen-filament-theme::foundation.ai.usage.col_time') }}</th>
                            <th>{{ __('jalen-filament-theme::foundation.ai.usage.col_operation') }}</th>
                            <th>{{ __('jalen-filament-theme::foundation.ai.usage.col_model') }}</th>
                            <th>{{ __('jalen-filament-theme::foundation.ai.usage.col_chars') }}</th>
                            <th>{{ __('jalen-filament-theme::foundation.ai.usage.col_duration') }}</th>
                            <th>{{ __('jalen-filament-theme::foundation.ai.usage.col_result') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recent as $log)
                            <tr>
                                <td>{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                                <td>{{ $log->operation }}</td>
                                <td>{{ $log->provider }} / {{ $log->model }}</td>
                                <td>{{ $log->input_chars }} → {{ $log->output_chars }}</td>
                                <td>{{ $log->duration_ms }} ms</td>
                                <td title="{{ $log->error }}">
                                    {{ $log->success ? __('jalen-filament-theme::foundation.ai.usage.ok') : __('jalen-filament-theme::foundation.ai.usage.failed') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>
</x-filament-panels::page>
