<?php

namespace App\Filament\Resources\HR\Projects\Schemas;

use App\Filament\DemoIconAlias;
use Filament\Infolists\Components\ColorEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Facades\FilamentIcon;
use Filament\Support\Icons\Heroicon;

class ProjectInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make(__('admin.tabs.project'))
                    ->schema([
                        Tab::make(__('admin.tabs.overview'))
                            ->icon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_HR_PROJECTS_INFOLIST_TABS_OVERVIEW) ?? Heroicon::InformationCircle)
                            ->columns(2)
                            ->schema([
                                TextEntry::make('name')
                                    ->label(__('admin.fields.name')),
                                TextEntry::make('slug')
                                    ->label(__('admin.fields.slug'))
                                    ->copyable(),
                                TextEntry::make('department.name')
                                    ->label(__('admin.fields.department'))
                                    ->placeholder(__('admin.placeholders.no_department')),
                                TextEntry::make('status')
                                    ->label(__('admin.fields.status'))
                                    ->badge(),
                                TextEntry::make('priority')
                                    ->label(__('admin.fields.priority'))
                                    ->badge(),
                                ColorEntry::make('color')
                                    ->label(__('admin.fields.color'))
                                    ->placeholder(__('admin.placeholders.no_color')),
                                TextEntry::make('start_date')
                                    ->label(__('admin.fields.start_date'))
                                    ->date(),
                                TextEntry::make('end_date')
                                    ->label(__('admin.fields.end_date'))
                                    ->date()
                                    ->placeholder(__('admin.placeholders.no_end_date')),
                                TextEntry::make('description')
                                    ->label(__('admin.fields.description'))
                                    ->prose()
                                    ->markdown()
                                    ->columnSpanFull()
                                    ->placeholder(__('admin.placeholders.no_description')),
                            ]),

                        Tab::make(__('admin.tabs.budget'))
                            ->icon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_HR_PROJECTS_INFOLIST_TABS_BUDGET) ?? Heroicon::CurrencyDollar)
                            ->columns(2)
                            ->schema([
                                TextEntry::make('budget')
                                    ->label(__('admin.fields.budget'))
                                    ->money('usd')
                                    ->placeholder(__('admin.placeholders.zero_money')),
                                TextEntry::make('spent')
                                    ->label(__('admin.fields.spent'))
                                    ->money('usd')
                                    ->placeholder(__('admin.placeholders.zero_money')),
                                TextEntry::make('estimated_hours')
                                    ->label(__('admin.fields.estimated_hours'))
                                    ->numeric()
                                    ->suffix(' '.__('admin.suffixes.hours'))
                                    ->placeholder(__('admin.placeholders.zero')),
                                TextEntry::make('actual_hours')
                                    ->label(__('admin.fields.actual_hours'))
                                    ->numeric()
                                    ->suffix(' '.__('admin.suffixes.hours'))
                                    ->placeholder(__('admin.placeholders.zero')),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
