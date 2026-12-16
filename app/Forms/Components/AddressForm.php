<?php

namespace App\Forms\Components;

use App\Enums\CountryCode;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Illuminate\Database\Eloquent\Model;

class AddressForm extends Field
{
    protected string $view = 'filament-schemas::components.grid';

    /** @var string|callable|null */
    public $relationship = null;

    public function relationship(string | callable $relationship): static
    {
        $this->relationship = $relationship;

        return $this;
    }

    public function saveRelationships(): void
    {
        $state = $this->getState();
        $record = $this->getRecord();
        $relationship = $record?->{$this->getRelationship()}();

        if ($relationship === null) {
            return;
        } elseif ($address = $relationship->first()) {
            $address->update($state);
        } else {
            $relationship->updateOrCreate($state);
        }

        if ($record instanceof Model) {
            $record->touch();
        }
    }

    public function getDefaultChildComponents(): array
    {
        return [
            Grid::make()
                ->schema([
                    Select::make('country')
                        ->label(__('admin.fields.country'))
                        ->options(CountryCode::class)
                        ->searchable(),
                ]),
            TextInput::make('street')
                ->label(__('admin.fields.street'))
                ->maxLength(255),
            Grid::make(3)
                ->schema([
                    TextInput::make('city')
                        ->label(__('admin.fields.city'))
                        ->maxLength(255),
                    TextInput::make('state')
                        ->label(__('admin.fields.state'))
                        ->maxLength(255),
                    TextInput::make('zip')
                        ->label(__('admin.fields.zip'))
                        ->maxLength(255),
                ]),
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->afterStateHydrated(function (AddressForm $component, ?Model $record): void {
            $address = $record?->getRelationValue($this->getRelationship());

            $component->state($address ? $address->toArray() : [
                'country' => null,
                'street' => null,
                'city' => null,
                'state' => null,
                'zip' => null,
            ]);
        });

        $this->dehydrated(false);
    }

    public function getRelationship(): string
    {
        return $this->evaluate($this->relationship) ?? $this->getName();
    }
}
