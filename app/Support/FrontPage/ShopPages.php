<?php

declare(strict_types=1);

namespace App\Support\FrontPage;

use App\Models\Shop\Brand;
use App\Models\Shop\ShopArticle;
use App\Models\Shop\ShopCouponUsage;
use App\Models\Shop\ShopGroup;
use App\Support\ShopCatalog;
use Closure;

final class ShopPages
{
    /** @return array<string, Closure(array<string, mixed>): array<string, mixed>> */
    public static function map(): array
    {
        return [
            'front.shop.home' => static fn (array $data): array => self::home($data),
            'front.shop.index' => static fn (array $data): array => ShopListing::build($data),
            'front.shop.show' => static fn (array $data): array => ShopProductPage::build($data),
            'front.shop.checkout' => static fn (array $data): array => self::checkout($data),
            'front.shop.brand-show' => static fn (array $data): array => self::brand($data),
            'front.shop.coupon-center' => static fn (array $data): array => self::coupons($data),
            'front.shop.article' => static fn (array $data): array => self::article($data),
            'front.shop.group' => static fn (array $data): array => self::group($data),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function home(array $data): array
    {
        return [
            'title' => __('front.nav.home'),
            'description' => __('front.shop.home_lead'),
            'banner' => $data['banners']->first(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function checkout(array $data): array
    {
        $digital = $data['digital'] ?? false;
        $hasDigital = $data['hasDigital'] ?? $digital;
        $channels = $data['channels'] ?? null;
        $stores = $data['stores'] ?? collect();

        return [
            'title' => __('front.shop.checkout'),
            'description' => __('front.shop.checkout'),
            'deliveryNow' => $stores->isEmpty() ? 'express' : old('delivery_type', $data['delivery'] ?? 'express'),
            'couponNow' => old('coupon_code', session('shop_coupon')),
            'pointsNow' => old('points', session('shop_points', 0)),
            'digital' => $digital,
            'forumCredits' => $data['forumCredits'] ?? null,
            'hasDigital' => $hasDigital,
            'channels' => $channels,
            'payNow' => old('payment_method', self::defaultPayment((bool) $hasDigital, $channels)),
        ];
    }

    /** @param  array<string, mixed>|null  $channels */
    private static function defaultPayment(bool $hasDigital, ?array $channels): string
    {
        if (! $hasDigital) {
            return 'cash_on_delivery';
        }

        return $channels ? array_key_first($channels) : 'demo_online';
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function brand(array $data): array
    {
        /** @var Brand $brand */
        $brand = $data['brand'];
        $brandName = ShopCatalog::brandName((string) $brand->slug, $brand->name);
        $native = app()->getLocale() === 'zh_CN';

        return [
            'brandName' => $brandName,
            'title' => $native ? ($brand->seo_title ?: $brandName) : $brandName,
            'description' => $native
                ? ($brand->seo_description ?: strip_tags((string) $brand->description))
                : ShopCatalog::brandDescription($brand->description),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function coupons(array $data): array
    {
        $memberId = $data['memberId'] ?? null;

        return [
            'title' => __('front.shop.coupon_center'),
            'description' => __('front.shop.coupon_center'),
            'ownedIds' => $memberId
                ? ShopCouponUsage::query()->where('customer_id', $memberId)->pluck('coupon_id')
                : collect(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function article(array $data): array
    {
        /** @var ShopArticle $article */
        $article = $data['article'];
        $title = ShopCatalog::articleField((string) $article->slug, 'title', $article->title);

        return [
            'title' => $title,
            'description' => ShopCatalog::articleField((string) $article->slug, 'excerpt', $article->excerpt) ?: $title,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function group(array $data): array
    {
        /** @var ShopGroup $group */
        $group = $data['group'];

        return [
            'title' => __('front.shop.group'),
            'description' => __('front.shop.group'),
            'product' => $group->product,
        ];
    }
}
