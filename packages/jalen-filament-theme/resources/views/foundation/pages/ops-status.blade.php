<x-filament-panels::page>
    @php
        $queue = $this->queueCounts();
        $failedJobs = $this->recentFailedJobs();
        $doctor = $this->doctorRows();
        $na = __('jalen-filament-theme::foundation.ops.not_available');
    @endphp

    <x-filament::section compact :heading="__('jalen-filament-theme::foundation.ops.env_heading')">
        <div class="jalen-data-table">
            <table>
                <tbody>
                    @foreach ($this->environmentRows() as $row)
                        <tr>
                            <th>{{ $row['label'] }}</th>
                            <td>{{ $row['value'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-filament::section>

    <x-filament::section compact :heading="__('jalen-filament-theme::foundation.ops.doctor_heading')" :description="__('jalen-filament-theme::foundation.ops.doctor_help')">
        <div class="jalen-data-table jalen-data-table--fit">
            <table>
                <tbody>
                    @foreach ($doctor as $row)
                        <tr>
                            <th>{{ $row['label'] }}</th>
                            <td>{{ $row['status'] }}</td>
                            <td>{{ $row['detail'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-filament::section>

    <x-filament::section compact :heading="__('jalen-filament-theme::foundation.ops.queue_heading')" :description="__('jalen-filament-theme::foundation.ops.queue_description', ['pending' => $queue['pending'] ?? $na, 'failed' => $queue['failed'] ?? $na])">
        @if ($failedJobs === [])
            <p class="jalen-data-table__empty">{{ __('jalen-filament-theme::foundation.ops.failed_empty') }}</p>
        @else
            <div class="jalen-data-table">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>{{ __('jalen-filament-theme::foundation.ops.col_queue') }}</th>
                            <th>{{ __('jalen-filament-theme::foundation.ops.col_failed_at') }}</th>
                            <th>{{ __('jalen-filament-theme::foundation.ops.col_error') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($failedJobs as $job)
                            <tr>
                                <td><code>{{ $job['id'] }}</code></td>
                                <td>{{ $job['queue'] }}</td>
                                <td>{{ $job['failed_at'] }}</td>
                                <td>{{ $job['error'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="jalen-data-table__empty">{{ __('jalen-filament-theme::foundation.ops.failed_hint') }}</p>
        @endif
    </x-filament::section>

    <x-filament::section compact :heading="__('jalen-filament-theme::foundation.ops.schedule_heading')" :description="__('jalen-filament-theme::foundation.ops.schedule_description')">
        <pre class="jalen-ops-pre">{{ $this->scheduleList() }}</pre>
    </x-filament::section>
</x-filament-panels::page>
