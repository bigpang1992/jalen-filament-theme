<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Front\Concerns\HasShopCatalogQueries;
use App\Models\Shop\ShopArticle;
use App\Models\Shop\ShopCoupon;
use App\Models\Shop\ShopGroup;
use App\Models\Shop\ShopSeckill;
use App\Support\Mobile\FrontView;
use App\Support\ShopMember;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShopContentController extends Controller
{
    use HasShopCatalogQueries;

    public function seckills(Request $request): View
    {
        $all = ShopSeckill::query()->with('product')->where('is_active', true)->orderBy('starts_at')->get();
        $slots = $all->groupBy(fn (ShopSeckill $row): string => $row->starts_at->format('Y-m-d H:i').'|'.$row->ends_at->format('Y-m-d H:i'));
        $slot = (string) $request->query('slot', '');
        if ($slot === '' || ! $slots->has($slot)) {
            $live = $slots->first(fn ($rows): bool => $rows->contains(fn (ShopSeckill $row): bool => $row->isLive()));
            $slot = $live ? (string) $slots->search($live) : (string) ($slots->keys()->first() ?? '');
        }

        return FrontView::page('front.shop.seckills', [
            'slots' => $slots,
            'slot' => $slot,
            'seckills' => $slot !== '' ? $slots->get($slot, collect()) : $all,
        ]);
    }

    public function groupShow(string $locale, string $number): View
    {
        $group = ShopGroup::query()->with(['product', 'members'])->where('number', $number)->firstOrFail();

        return FrontView::page('front.shop.group', [
            'group' => $group,
        ]);
    }

    public function help(): View
    {
        return FrontView::page('front.shop.help', [
            'articles' => ShopArticle::query()->visible()->where('kind', 'help')->orderBy('sort')->get(),
        ]);
    }

    public function helpShow(string $locale, string $slug): View
    {
        $article = ShopArticle::query()->visible()->where('kind', 'help')->where('slug', $slug)->firstOrFail();

        return FrontView::page('front.shop.article', ['article' => $article]);
    }

    public function news(): View
    {
        return FrontView::page('front.shop.news', [
            'articles' => ShopArticle::query()->visible()->where('kind', 'news')->orderByDesc('published_at')->paginate(10),
        ]);
    }

    public function newsShow(string $locale, string $slug): View
    {
        $article = ShopArticle::query()->visible()->where('kind', 'news')->where('slug', $slug)->firstOrFail();

        return FrontView::page('front.shop.article', ['article' => $article]);
    }

    public function pageShow(string $locale, string $slug): View
    {
        $article = ShopArticle::query()->visible()->where('kind', 'page')->where('slug', $slug)->firstOrFail();

        return FrontView::page('front.shop.article', ['article' => $article]);
    }

    public function couponCenter(): View
    {
        return FrontView::page('front.shop.coupon-center', [
            'coupons' => ShopCoupon::query()->where('is_active', true)->latest()->get(),
            'memberId' => ShopMember::id(),
        ]);
    }

    public function groups(): View
    {
        return FrontView::page('front.shop.groups', [
            'products' => $this->visibleProducts()->where('group_enabled', true)->paginate(12),
        ]);
    }
}
