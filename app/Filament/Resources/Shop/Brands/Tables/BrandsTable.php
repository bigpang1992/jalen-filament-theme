<?php

namespace App\Filament\Resources\Shop\Brands\Tables;

use App\Filament\DemoIconAlias;
use App\Models\Shop\Brand;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Facades\FilamentIcon;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;

class BrandsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('admin.fields.name'))
                    ->searchable()
                    ->sortable()
                    ->weight(FontWeight::Medium),
                TextColumn::make('website')
                    ->label(__('admin.fields.website'))
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                IconColumn::make('is_visible')
                    ->label(__('admin.fields.is_visible'))
                    ->sortable(),
                TextColumn::make('updated_at')
                    ->label(__('admin.fields.updated_at'))
                    ->date()
                    ->sortable()
                    ->toggleable()
                    ->toggledHiddenByDefault(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                Action::make('visit_website')
                    ->label(__('admin.actions.visit_website'))
                    ->icon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_SHOP_BRANDS_ACTIONS_VISIT_WEBSITE) ?? Heroicon::ArrowTopRightOnSquare)
                    ->color('gray')
                    ->tooltip(__('admin.actions.visit_website'))
                    ->url(fn (Brand $record): ?string => $record->website)
                    ->openUrlInNewTab()
                    ->hidden(fn (Brand $record): bool => blank($record->website)),
                Action::make('toggle_visibility')
                    ->label(fn (Brand $record): string => $record->is_visible
                        ? __('admin.actions.hide_brand')
                        : __('admin.actions.show_brand'))
                    ->icon(fn (Brand $record): string | BackedEnum | Htmlable => $record->is_visible
                        ? (FilamentIcon::resolve(DemoIconAlias::RESOURCES_SHOP_BRANDS_ACTIONS_HIDE) ?? Heroicon::EyeSlash)
                        : (FilamentIcon::resolve(DemoIconAlias::RESOURCES_SHOP_BRANDS_ACTIONS_SHOW) ?? Heroicon::Eye))
                    ->color('gray')
                    ->tooltip(fn (Brand $record): string => $record->is_visible
                        ? __('admin.actions.hide_brand')
                        : __('admin.actions.show_brand'))
                    ->action(fn (Brand $record) => $record->update(['is_visible' => ! $record->is_visible])),
                EditAction::make(),
            ])
            ->groupedBulkActions([
                DeleteBulkAction::make()
                    ->action(function (): void {
                        Notification::make()
                            ->title(__('admin.notifications.demo_keep'))
                            ->warning()
                            ->send();
                    }),
            ])
            ->defaultSort('sort')
            ->reorderable('sort');
    }
}
