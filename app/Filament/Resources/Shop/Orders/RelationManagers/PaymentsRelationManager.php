<?php

namespace App\Filament\Resources\Shop\Orders\RelationManagers;

use App\Enums\CurrencyCode;
use App\Enums\PaymentMethod;
use App\Filament\Concerns\HasTranslatedRelationTitle;
use App\Filament\Resources\Shop\Orders\Schemas\OrderEditGuard;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\ColumnGroup;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class PaymentsRelationManager extends RelationManager
{
    use HasTranslatedRelationTitle;

    protected static string $relationship = 'payments';

    protected static string $titleTranslationKey = 'nav.payments';

    protected static ?string $recordTitleAttribute = 'reference';

    public function isReadOnly(): bool
    {
        return parent::isReadOnly() || OrderEditGuard::isLocked($this->getOwnerRecord());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('reference')
                    ->label(__('admin.fields.reference'))
                    ->columnSpan('full')
                    ->required(),

                TextInput::make('amount')
                    ->label(__('admin.fields.amount'))
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(99999999.99)
                    ->rules(['regex:/^\d{1,6}(\.\d{0,2})?$/'])
                    ->required(),

                Select::make('currency')
                    ->label(__('admin.fields.currency'))
                    ->options(CurrencyCode::class)
                    ->searchable()
                    ->required(),

                ToggleButtons::make('provider')
                    ->label(__('admin.fields.provider'))
                    ->inline()
                    ->grouped()
                    ->options([
                        'stripe' => 'Stripe',
                        'paypal' => 'PayPal',
                    ])
                    ->required(),

                ToggleButtons::make('method')
                    ->label(__('admin.fields.method'))
                    ->inline()
                    ->options(PaymentMethod::class)
                    ->required(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                ColumnGroup::make(__('admin.sections.details'))
                    ->columns([
                        TextColumn::make('reference')
                            ->label(__('admin.fields.reference'))
                            ->searchable()
                            ->copyable()
                            ->weight(FontWeight::Medium),

                        TextColumn::make('amount')
                            ->label(__('admin.fields.amount'))
                            ->sortable()
                            ->money(fn ($record) => $record->currency->value)
                            ->alignEnd(),
                    ]),

                ColumnGroup::make(__('admin.sections.context'))
                    ->columns([
                        TextColumn::make('provider')
                            ->label(__('admin.fields.provider'))
                            ->formatStateUsing(fn ($state) => Str::headline($state))
                            ->sortable(),

                        TextColumn::make('method')
                            ->label(__('admin.fields.method'))
                            ->sortable(),
                    ]),
            ])
            ->filters([
                //
            ])
            ->defaultSort('created_at', 'desc')
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->groupedBulkActions([
                DeleteBulkAction::make(),
            ]);
    }
}
