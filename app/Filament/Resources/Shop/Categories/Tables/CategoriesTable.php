<?php

namespace App\Filament\Resources\Shop\Categories\Tables;

use App\Filament\DemoIconAlias;
use App\Models\Shop\ProductCategory;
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

class CategoriesTable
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
                TextColumn::make('parent.name')
                    ->label(__('admin.fields.parent_category'))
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
            ->defaultSort('name')
            ->recordActions([
                Action::make('toggle_visibility')
                    ->link()
                    ->icon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_SHOP_CATEGORIES_ACTIONS_TOGGLE_VISIBILITY) ?? Heroicon::Eye)
                    ->color('gray')
                    ->label(fn (ProductCategory $record): string => $record->is_visible
                        ? __('admin.actions.hide')
                        : __('admin.actions.show'))
                    ->action(fn (ProductCategory $record) => $record->update(['is_visible' => ! $record->is_visible])),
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
            ]);
    }
}
