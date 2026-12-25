<?php

namespace App\Filament\Resources\Blog\Posts\Schemas;

use App\Models\Blog\Post;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\SpatieTagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;
use Jalen\FilamentTheme\Ai\Support\AiTextActions;
use Jalen\FilamentTheme\ImageUpload;

class PostForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->schema([
                        AiTextActions::attach(
                            TextInput::make('title')
                                ->label(__('admin.fields.title'))
                                ->required()
                                ->live(onBlur: true)
                                ->maxLength(255)
                                ->afterStateUpdated(fn (string $operation, $state, Set $set) => $operation === 'create' ? $set('slug', Str::slug($state)) : null),
                            ['generate', 'rewrite', 'translate'],
                            ['fieldKind' => 'title'],
                        ),

                        TextInput::make('slug')
                            ->label(__('admin.fields.slug'))
                            ->disabled()
                            ->dehydrated()
                            ->required()
                            ->maxLength(255)
                            ->unique(Post::class, 'slug', ignoreRecord: true),

                        AiTextActions::attach(
                            RichEditor::make('content')
                                ->label(__('admin.fields.content'))
                                ->required()
                                ->columnSpan('full'),
                            ['generate', 'rewrite', 'translate'],
                            ['fieldKind' => 'body'],
                        ),

                        Select::make('author_id')
                            ->label(__('admin.fields.author'))
                            ->relationship('author', 'name')
                            ->searchable()
                            ->required(),

                        Select::make('post_category_id')
                            ->label(__('admin.fields.post_category'))
                            ->relationship('postCategory', 'name')
                            ->searchable()
                            ->required(),

                        DatePicker::make('published_at')
                            ->label(__('admin.fields.published_at')),

                        SpatieTagsInput::make('tags')
                            ->label(__('admin.fields.tags')),
                    ])
                    ->columns(2),

                Section::make(__('admin.sections.seo'))
                    ->schema([
                        AiTextActions::attach(
                            TextInput::make('seo_title')
                                ->label(__('admin.fields.seo_title'))
                                ->maxLength(60),
                            ['seo', 'rewrite', 'translate'],
                            [
                                'titleField' => 'title',
                                'contentField' => 'content',
                                'seoTitleField' => 'seo_title',
                                'seoDescriptionField' => 'seo_description',
                            ],
                        ),
                        Textarea::make('seo_description')
                            ->label(__('admin.fields.seo_description'))
                            ->rows(3)
                            ->maxLength(160)
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->collapsible(),

                Section::make(__('admin.sections.image'))
                    ->schema([
                        ImageUpload::style(
                            SpatieMediaLibraryFileUpload::make('image')
                                ->collection('post-images')
                                ->hiddenLabel()
                                ->acceptedFileTypes(['image/jpeg']),
                            ImageUpload::VARIANT_COVER,
                        ),
                    ])
                    ->collapsible(),
            ]);
    }
}
