<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Front\Concerns\HasShopCatalogQueries;
use App\Models\Shop\ShopFavorite;
use App\Models\Shop\ShopGroup;
use App\Models\Shop\ShopSeckill;
use App\Support\Feedback\FrontFeedback;
use App\Support\Mobile\FrontView;
use App\Support\Shop\ShopDigital;
use App\Support\ShopCart;
use App\Support\ShopCheckout;
use App\Support\ShopMember;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ShopCartController extends Controller
{
    use HasShopCatalogQueries;

    public function cart(): View
    {
        $quote = ShopCheckout::quote();

        return FrontView::page('front.shop.cart', [
            'lines' => ShopCart::lines(),
            'subtotal' => $quote['subtotal'],
            'shipping' => $quote['shipping'],
            'tax' => $quote['tax'],
            'payable' => $quote['payable'],
        ]);
    }

    public function addToCart(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer'],
            'sku_id' => ['nullable', 'integer'],
            'qty' => ['nullable', 'integer', 'min:1', 'max:99'],
            'seckill_id' => ['nullable', 'integer'],
            'group_id' => ['nullable', 'integer'],
            'start_group' => ['nullable', 'boolean'],
            'buy_now' => ['nullable', 'boolean'],
        ]);

        $product = $this->visibleProducts()->with('skus')->whereKey($data['product_id'])->firstOrFail();
        $sku = null;
        if (ShopDigital::isDigital($product) && (! empty($data['group_id']) || ! empty($data['start_group']))) {
            return back()->with('shop_error', __('front.forum.error_digital_group'));
        }
        if (! ShopDigital::usesCodes($product) && $product->skus->where('is_visible', true)->isNotEmpty()) {
            $sku = $product->skus->firstWhere('id', (int) ($data['sku_id'] ?? 0));
            if (! $sku || ! $sku->is_visible) {
                return FrontFeedback::onField(back()->with('shop_error', __('front.shop.pick_sku')), 'sku_id');
            }
        }

        $seckill = null;
        if (! empty($data['seckill_id'])) {
            $seckill = ShopSeckill::query()->whereKey($data['seckill_id'])->where('product_id', $product->id)->first();
            if (! $seckill || ! $seckill->isLive()) {
                return back()->with('shop_error', __('front.shop.seckill_over'));
            }
        }

        $groupId = ! empty($data['group_id']) ? (int) $data['group_id'] : null;
        if (! empty($data['start_group'])) {
            if (! ShopMember::check()) {
                return redirect()->guest(route('front.shop.login'));
            }
            if (! $product->group_enabled) {
                return back()->with('shop_error', __('front.shop.group_closed'));
            }
            $group = ShopGroup::query()->create([
                'number' => 'GP'.now()->format('ymdHis').Str::upper(Str::random(3)),
                'product_id' => $product->id,
                'sku_id' => $sku?->id,
                'leader_id' => ShopMember::id(),
                'need_size' => max(2, (int) $product->group_size),
                'price' => $product->group_price ?: $product->price,
                'status' => 'open',
                'expires_at' => now()->addDay(),
            ]);
            $groupId = $group->id;
        } elseif ($groupId) {
            if (! ShopMember::check()) {
                return redirect()->guest(route('front.shop.login'));
            }
            $group = ShopGroup::query()->find($groupId);
            if (! $group || ! $group->isOpen() || (int) $group->product_id !== (int) $product->id) {
                return back()->with('shop_error', __('front.shop.group_closed'));
            }
        }

        $stock = ShopCart::stockOf($product, $sku, $seckill);
        if ($stock < 1 && ! ShopDigital::allowsBackorder($product)) {
            return back()->with('shop_error', __('front.shop.sold_out'));
        }

        ShopCart::add($product, (int) ($data['qty'] ?? 1), $sku, $seckill, $groupId);

        if (! empty($data['buy_now'])) {
            ShopCart::selectOnly(ShopCart::lineKey($product->id, $sku?->id, $seckill?->id, $groupId));

            return redirect()->route('front.shop.checkout');
        }

        return back()->with('shop_ok', __('front.shop.added'));
    }

    public function selectCart(Request $request): RedirectResponse
    {
        $keys = $request->input('keys', []);
        ShopCart::select(is_array($keys) ? array_map('strval', $keys) : []);

        return back();
    }

    public function updateCart(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'key' => ['nullable', 'string', 'max:80'],
            'product_id' => ['nullable', 'integer'],
            'qty' => ['required', 'integer', 'min:0', 'max:99'],
        ]);
        if (! empty($data['key'])) {
            ShopCart::update((string) $data['key'], (int) $data['qty']);
        } else {
            ShopCart::updateByProduct((int) $data['product_id'], (int) $data['qty']);
        }

        return back()->with('shop_ok', __('front.shop.cart_updated'));
    }

    public function toggleFavorite(Request $request): RedirectResponse
    {
        if (! ShopMember::check()) {
            return redirect()->guest(route('front.shop.login'));
        }
        $product = $this->visibleProducts()->whereKey((int) $request->input('product_id'))->firstOrFail();
        $existing = ShopFavorite::query()->where('customer_id', ShopMember::id())->where('product_id', $product->id)->first();
        if ($existing) {
            $existing->delete();
        } else {
            ShopFavorite::query()->create([
                'customer_id' => ShopMember::id(),
                'product_id' => $product->id,
            ]);
        }

        return back();
    }
}
