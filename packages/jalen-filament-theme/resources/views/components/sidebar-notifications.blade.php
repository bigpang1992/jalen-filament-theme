<div class="jalen-sidebar-notifications">
    @livewire(filament()->getDatabaseNotificationsLivewireComponent(), [
        'lazy' => filament()->hasLazyLoadedDatabaseNotifications(),
        'position' => \Filament\Enums\DatabaseNotificationsPosition::Sidebar,
    ])
</div>
