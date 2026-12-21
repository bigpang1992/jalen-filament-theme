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
    @php $viewed = $this->topViewed(); @endphp
    @if ($viewed->isNotEmpty())
        <x-filament::section class="mt-6">
            <p>{{ __('admin.fields.view_rank') }}</p>
            <ul>
                @foreach ($viewed as $product)
                    <li>{{ $product->name }} · {{ (int) $product->view_count }} / {{ (int) $product->sales_count }}</li>
                @endforeach
            </ul>
        </x-filament::section>
    @endif
</x-filament-panels::page>
