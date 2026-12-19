<?php

namespace App\Filament\Support;

use App\Support\FrontLocale;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;

final class FrontI18nForm
{
    public static function jsonSection(): Section
    {
        return Section::make(__('admin.sections.i18n'))
            ->collapsed()
            ->schema([
                Textarea::make('i18n')
                    ->label(__('admin.fields.i18n'))
                    ->helperText(__('admin.fields.i18n_help', [
                        'locales' => implode(', ', FrontLocale::codes()),
                    ]))
                    ->rows(10)
                    ->formatStateUsing(function (mixed $state): string {
                        if (is_string($state)) {
                            return $state;
                        }
                        if (! is_array($state) || $state === []) {
                            return '';
                        }

                        return (string) json_encode($state, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
                    })
                    ->dehydrateStateUsing(function (mixed $state): ?array {
                        if (is_array($state)) {
                            return $state;
                        }
                        if (! is_string($state) || trim($state) === '') {
                            return null;
                        }
                        $decoded = json_decode($state, true);

                        return is_array($decoded) ? $decoded : null;
                    })
                    ->columnSpanFull(),
            ]);
    }
}
