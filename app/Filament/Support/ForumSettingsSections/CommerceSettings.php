<?php

declare(strict_types=1);

namespace App\Filament\Support\ForumSettingsSections;

use App\Enums\Shop\CodeRefundPolicy;
use App\Enums\Shop\DigitalAfterSalePolicy;
use App\Filament\Support\ForumAdmin;
use App\Support\Forum\ForumSettings;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;

final class CommerceSettings
{
    private const GROUP = 'forum_commerce';

    /** @return list<Component> */
    public static function sections(): array
    {
        return [
            Section::make((string) __(self::GROUP.'.settings_section'))
                ->columns(2)
                ->collapsible()
                ->schema([
                    self::select('code_refund_policy', CodeRefundPolicy::class),
                    self::select('digital_after_sale', DigitalAfterSalePolicy::class),
                    ForumAdmin::setting(self::GROUP, 'digital_after_sale_days', 365)->helperText(__('forum_commerce.help_unlimited')),
                    ForumAdmin::setting(self::GROUP, 'order_timeout_minutes', 10080)->helperText(__('forum_commerce.help_off')),
                    ForumAdmin::setting(self::GROUP, 'membership_remind_days', 90)->helperText(__('forum_commerce.help_off')),
                ]),
        ];
    }

    /** @param  class-string<CodeRefundPolicy|DigitalAfterSalePolicy>  $enum */
    public static function options(string $enum): array
    {
        $options = [];
        foreach ($enum::cases() as $case) {
            $options[$case->value] = $case->getLabel();
        }

        return $options;
    }

    /** @param  class-string<CodeRefundPolicy|DigitalAfterSalePolicy>  $enum */
    private static function select(string $key, string $enum): Select
    {
        return Select::make($key)
            ->label((string) __(self::GROUP.'.setting_'.$key))
            ->options(self::options($enum))
            ->default(ForumSettings::DEFAULTS[$key])
            ->selectablePlaceholder(false)
            ->required();
    }
}
