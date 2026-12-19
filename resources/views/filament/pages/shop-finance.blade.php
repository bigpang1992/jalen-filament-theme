<x-filament-panels::page>
    @php $stats = $this->stats(); @endphp
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <x-filament::section>
            <p>{{ __('admin.fields.paid_amount') }}</p>
            <p>¥{{ number_format($stats['paid'], 2) }}</p>
        </x-filament::section>
        <x-filament::section>
            <p>{{ __('admin.fields.cod_amount') }}</p>
            <p>¥{{ number_format($stats['cod'], 2) }}</p>
        </x-filament::section>
        <x-filament::section>
            <p>{{ __('admin.fields.refund_amount') }}</p>
            <p>¥{{ number_format($stats['refund'], 2) }}</p>
        </x-filament::section>
        <x-filament::section>
            <p>{{ __('admin.nav.orders') }}</p>
            <p>{{ $stats['orders'] }}</p>
        </x-filament::section>
    </div>
</x-filament-panels::page>
