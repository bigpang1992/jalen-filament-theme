<?php

declare(strict_types=1);

namespace App\Filament\Resources\AiCs\Faqs;

use App\Filament\Concerns\GatesAiCs;
use App\Filament\Resources\AiCs\Faqs\Pages\CreateAiCsFaq;
use App\Filament\Resources\AiCs\Faqs\Pages\EditAiCsFaq;
use App\Filament\Resources\AiCs\Faqs\Pages\ListAiCsFaqs;
use App\Filament\Support\FrontI18nForm;
use App\Models\AiCs\AiCsFaq;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;

/**
 * @extends resource<AiCsFaq>
 */
class AiCsFaqResource extends Resource
{
    use GatesAiCs;

    protected static string $appModule = 'ai_cs';

    protected static string $permissionPrefix = 'ai_cs';

    protected static ?string $model = AiCsFaq::class;

    protected static ?string $slug = 'ai-cs/faqs';

    protected static ?int $navigationSort = 2;

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return Heroicon::OutlinedQuestionMarkCircle;
    }

    public static function getNavigationLabel(): string
    {
        return (string) __('admin.nav.ai_cs_faqs');
    }

    public static function getModelLabel(): string
    {
        return (string) __('admin.nav.ai_cs_faqs');
    }

    public static function getPluralModelLabel(): string
    {
        return static::getModelLabel();
    }

    /**
     * @return list<array{name: string, type: string, label: string, max?: int, rows?: int}>
     */
    public static function frontI18nSpec(): array
    {
        return [
            ['name' => 'question', 'type' => 'text', 'label' => (string) __('admin.ai_cs.question'), 'max' => 240],
            ['name' => 'answer', 'type' => 'textarea', 'label' => (string) __('admin.ai_cs.answer'), 'rows' => 4],
        ];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('question')->label(__('admin.ai_cs.question'))->required()->maxLength(240),
            Textarea::make('answer')->label(__('admin.ai_cs.answer'))->required()->rows(5)->columnSpanFull(),
            TextInput::make('sort')->label(__('admin.fields.sort'))->numeric()->default(0),
            Toggle::make('is_enabled')->label(__('admin.ai_cs.enabled'))->default(true),
            FrontI18nForm::section(self::frontI18nSpec()),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('question')->label(__('admin.ai_cs.question'))->searchable()->limit(40),
                IconColumn::make('is_enabled')->label(__('admin.ai_cs.enabled'))->boolean(),
                TextColumn::make('sort')->label(__('admin.fields.sort')),
                TextColumn::make('updated_at')->label(__('admin.fields.updated_at'))->dateTime(),
            ])
            ->defaultSort('sort')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAiCsFaqs::route('/'),
            'create' => CreateAiCsFaq::route('/create'),
            'edit' => EditAiCsFaq::route('/{record}/edit'),
        ];
    }
}
