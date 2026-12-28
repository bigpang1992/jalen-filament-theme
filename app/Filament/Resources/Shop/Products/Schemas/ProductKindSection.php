<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Products\Schemas;

use App\Enums\ProductKind;
use App\Enums\Shop\CodeRefundPolicy;
use App\Filament\Support\ForumAdmin;
use App\Filament\Support\ForumSettingsSections\CommerceSettings;
use App\Models\Forum\ForumMembershipPlan;
use App\Support\AppModules;
use App\Support\Shop\ShopDigital;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;

final class ProductKindSection
{
    public static function make(): Section
    {
        $kinds = [];
        foreach ([ProductKind::Physical, ProductKind::Virtual, ProductKind::Membership] as $kind) {
            $kinds[$kind->value] = $kind->getLabel();
        }
        $isVirtual = fn (Get $get): bool => $get('product_kind') === ProductKind::Virtual->value;
        $isMembership = fn (Get $get): bool => $get('product_kind') === ProductKind::Membership->value;

        return Section::make(ForumAdmin::label('section_kind'))
            ->description(ForumAdmin::label('kind_help'))
            ->visible(fn (): bool => AppModules::hasForum())
            ->columns(2)
            ->schema([
                Select::make('product_kind')
                    ->label(ForumAdmin::label('product_kind'))
                    ->options($kinds)
                    ->default(ProductKind::Physical->value)
                    ->selectablePlaceholder(false)
                    ->required()
                    ->live(),
                Select::make('virtual_mode')
                    ->label(ForumAdmin::label('virtual_mode'))
                    ->options(ForumAdmin::options('mode', [ShopDigital::MODE_CONTENT, ShopDigital::MODE_CODE]))
                    ->default(ShopDigital::MODE_CONTENT)
                    ->selectablePlaceholder(false)
                    ->helperText(ForumAdmin::label('mode_help'))
                    ->visible($isVirtual)
                    ->required($isVirtual)
                    ->live(),
                Select::make('code_refund_policy')
                    ->label(__('forum_commerce.setting_code_refund_policy'))
                    ->options(CommerceSettings::options(CodeRefundPolicy::class))
                    ->placeholder(__('forum_commerce.follow_global'))
                    ->visible(fn (Get $get): bool => $isVirtual($get) && $get('virtual_mode') === ShopDigital::MODE_CODE),
                Textarea::make('virtual_content')
                    ->label(ForumAdmin::label('virtual_content'))
                    ->rows(4)
                    ->maxLength(5000)
                    ->columnSpanFull()
                    ->visible(fn (Get $get): bool => $isVirtual($get) && $get('virtual_mode') === ShopDigital::MODE_CONTENT)
                    ->required(fn (Get $get): bool => $isVirtual($get) && $get('virtual_mode') === ShopDigital::MODE_CONTENT),
                Select::make('membership_plan_id')
                    ->label(ForumAdmin::label('membership_plan_id'))
                    ->options(fn (): array => ForumMembershipPlan::query()->orderBy('sort')->pluck('name', 'id')->all())
                    ->visible($isMembership)
                    ->required($isMembership),
            ]);
    }
}
