<?php

namespace App\Filament\Resources\Shop\Customers\RelationManagers;

use App\Enums\CurrencyCode;
use App\Enums\PaymentMethod;
use App\Filament\Concerns\HasTranslatedRelationTitle;
use App\Filament\Resources\Shop\Orders\OrderResource;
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
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class PaymentsRelationManager extends RelationManager
{
    use HasTranslatedRelationTitle;

    protected static string $relationship = 'payments';

    protected static string $titleTranslationKey = 'nav.payments';

    protected static ?string $recordTitleAttribute = 'reference';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('order_id')
                    ->label(__('admin.fields.order'))
                    ->relationship(
                        'order',
                        'number',
                        fn (Builder $query, RelationManager $livewire) => $query->whereBelongsTo($livewire->ownerRecord)
                    )
                    ->searchable()
                    ->hiddenOn('edit')
                    ->required(),

                TextInput::make('reference')
                    ->label(__('admin.fields.reference'))
                    ->columnSpan(fn (string $operation) => $operation === 'edit' ? 2 : 1)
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
                TextColumn::make('order.number')
                    ->label(__('admin.fields.order'))
                    ->url(fn ($record) => OrderResource::getUrl('edit', [$record->order]))
                    ->searchable()
                    ->sortable()
                    ->weight(FontWeight::Medium),

                ColumnGroup::make(__('admin.sections.details'))
                    ->columns([
                        TextColumn::make('reference')
                            ->label(__('admin.fields.reference'))
                            ->searchable()
                            ->copyable(),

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
