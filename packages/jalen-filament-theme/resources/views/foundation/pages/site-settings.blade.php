<x-filament-panels::page>
    <form wire:submit="save" class="jalen-settings-form">
        {{ $this->form }}

        <div class="jalen-form-page-actions">
            <x-filament::button type="submit">
                {{ __('jalen-filament-theme::foundation.site.save') }}
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
