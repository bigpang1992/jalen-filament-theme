<x-filament-panels::page>
    <form wire:submit="save">
        {{ $this->form }}

        <div class="fi-form-actions" style="margin-top: 1.25rem;">
            <x-filament::button type="submit">
                {{ __('admin.site.save') }}
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
