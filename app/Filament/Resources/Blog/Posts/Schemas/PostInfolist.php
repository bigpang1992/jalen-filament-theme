<?php

namespace App\Filament\Resources\Blog\Posts\Schemas;

use Filament\Infolists\Components\SpatieMediaLibraryImageEntry;
use Filament\Infolists\Components\SpatieTagsEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Flex;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PostInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->schema([
                        Flex::make([
                            Grid::make(2)
                                ->schema([
                                    Group::make([
                                        TextEntry::make('title')
                                            ->label(__('admin.fields.title')),
                                        TextEntry::make('slug')
                                            ->label(__('admin.fields.slug'))
                                            ->copyable(),
                                        TextEntry::make('published_at')
                                            ->label(__('admin.fields.published_at'))
                                            ->badge()
                                            ->date()
                                            ->color('success')
                                            ->placeholder(__('admin.placeholders.unpublished')),
                                    ]),
                                    Group::make([
                                        TextEntry::make('author.name')
                                            ->label(__('admin.fields.author'))
                                            ->placeholder(__('admin.placeholders.no_author')),
                                        TextEntry::make('postCategory.name')
                                            ->label(__('admin.fields.post_category'))
                                            ->placeholder(__('admin.placeholders.uncategorized')),
                                        SpatieTagsEntry::make('tags')
                                            ->label(__('admin.fields.tags')),
                                    ]),
                                ]),
                            SpatieMediaLibraryImageEntry::make('image')
                                ->collection('post-images')
                                ->hiddenLabel()
                                ->grow(false),
                        ])->from('lg'),
                    ]),
                Section::make(__('admin.sections.content'))
                    ->schema([
                        TextEntry::make('content')
                            ->prose()
                            ->markdown()
                            ->hiddenLabel(),
                    ])
                    ->collapsible(),
            ]);
    }
}
