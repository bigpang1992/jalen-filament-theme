<div class="jalen-catalog-live jalen-catalog-live--actions">
    @switch($demo)
        @case('btn-primary')
            {{ $this->primaryAction }}
            @break
        @case('btn-secondary')
            {{ $this->secondaryAction }}
            @break
        @case('btn-warning')
            {{ $this->warningAction }}
            @break
        @case('btn-danger')
            {{ $this->dangerAction }}
            @break
        @case('btn-success')
            {{ $this->successAction }}
            @break
        @case('btn-outline')
            {{ $this->outlineAction }}
            @break
        @case('btn-icon')
            {{ $this->iconAction }}
            @break
        @case('notice-toast')
            {{ $this->toastAction }}
            @break
        @case('overlay-modal')
            {{ $this->modalAction }}
            @break
        @case('overlay-slideover')
            {{ $this->slideOverAction }}
            @break
        @default
            <p class="jalen-catalog-summary">暂无预览</p>
    @endswitch

    <x-filament-actions::modals />
</div>
