<?php

namespace App\Http\Controllers\Front;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Shop\Order;
use App\Models\Shop\Product;
use App\Models\Shop\ShopAfterSale;
use App\Models\Shop\ShopPickupStore;
use App\Models\Shop\ShopRmaReason;
use App\Support\AppModules;
use App\Support\Feedback\FrontFeedback;
use App\Support\Forum\ForumRewards;
use App\Support\Mobile\FrontView;
use App\Support\Shop\Payment\PaymentRegistry;
use App\Support\Shop\ShopAfterSales;
use App\Support\Shop\ShopCheckoutInput;
use App\Support\Shop\ShopDigital;
use App\Support\Shop\ShopForumCheckout;
use App\Support\Shop\ShopForumOrderActions;
use App\Support\Shop\ShopOrderTransitions;
use App\Support\Shop\ShopReviews;
use App\Support\ShopCart;
use App\Support\ShopCheckout;
use App\Support\ShopCheckoutIdempotency;
use App\Support\ShopMember;
use App\Support\TableExists;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ShopOrderController extends Controller
{
    public function checkout(Request $request): View|RedirectResponse
    {
        $lines = ShopCart::lines(true);
        if ($lines->isEmpty()) {
            return redirect()->route('front.shop.cart')->with('shop_error', ShopCart::lines()->isEmpty() ? __('front.shop.cart_empty') : __('front.shop.cart_none_selected'));
        }

        $cartMode = ShopDigital::cartMode($lines);
        $digital = $cartMode === ShopDigital::DELIVERY;
        $hasDigital = ShopDigital::hasDigital($lines);
        if ($hasDigital && ! ShopMember::check()) {
            return redirect()->guest(route('front.shop.login'))->with('shop_error', __('front.forum.error_digital_login'));
        }
        ShopCheckoutInput::rememberOffers($request);

        $stores = ShopPickupStore::query()->where('is_active', true)->orderBy('sort')->orderBy('id')->get();
        $delivery = $stores->isEmpty() ? 'express' : (string) session('shop_delivery', 'express');
        $quote = ShopCheckout::quote(session('shop_coupon'), (int) session('shop_points', 0), $delivery);
        $rejectedCoupon = ShopCheckoutInput::dropRejectedCoupon($quote);
        $member = ShopMember::user();
        $addresses = $member ? $member->shopAddresses()->orderByDesc('is_default')->get() : collect();
        $default = $addresses->firstWhere('is_default', true) ?? $addresses->first();

        return FrontView::page('front.shop.checkout', [
            'lines' => $lines,
            'quote' => $quote,
            'member' => $member,
            'addresses' => $addresses,
            'defaultAddress' => $default,
            'stores' => $stores,
            'delivery' => $delivery,
            'rejectedCoupon' => $rejectedCoupon,
            'idempotencyKey' => ShopCheckoutIdempotency::issueForCheckout(),
            'digital' => $digital,
            'hasDigital' => $hasDigital,
            'channels' => AppModules::hasForum() ? PaymentRegistry::availableTo($member !== null) : null,
            'forumCredits' => $member && ShopForumCheckout::isRedeemEnabled()
                ? ForumRewards::balance((int) $member->id)
                : null,
        ]);
    }

    public function placeOrder(Request $request): RedirectResponse
    {
        $member = ShopMember::user();
        $posted = trim((string) $request->input('idempotency_key', ''));
        $replay = ShopForumOrderActions::replayCheckout($posted);
        if ($replay) {
            return $replay;
        }
        $issued = ShopCheckoutIdempotency::issueForCheckout();
        $key = ($posted !== '' && hash_equals($issued, $posted)) ? $posted : $issued;
        $request->merge(['idempotency_key' => $key]);
        $replay = ShopForumOrderActions::replayCheckout($key);
        if ($replay) {
            return $replay;
        }
        $data = ShopCheckoutInput::validate($request, $member);
        $data['idempotency_key'] = $key;

        try {
            $order = ShopCheckout::place($data);
        } catch (ValidationException $e) {
            return FrontFeedback::fromException(back()->withInput(), $e);
        }

        ShopCart::removeSelected();
        session(['shop_last_order' => $order->number]);
        session()->forget('shop_delivery');

        return redirect()->route('front.shop.checkout.success', ['number' => $order->number])
            ->with('shop_ok', __('front.shop.order_ok'));
    }

    public function orders(Request $request): View
    {
        $member = ShopMember::user();
        $status = trim((string) $request->query('status', ''));
        $mineQuery = $member
            ? Order::query()->with(['orderItems.product'])->where('customer_id', $member->id)->latest()
            : null;
        if ($mineQuery && $status === 'unpaid') {
            $mineQuery->whereNull('paid_at')->where('status', '!=', OrderStatus::Cancelled);
        } elseif ($mineQuery && in_array($status, ['new', 'processing', 'shipped', 'delivered', 'cancelled'], true)) {
            $mineQuery->where('status', $status);
        }
        $mine = $mineQuery?->paginate(10)->withQueryString();

        $number = trim((string) $request->query('number', session('shop_last_order', '')));
        $phone = trim((string) $request->query('phone', ''));
        $order = null;
        if ($number !== '' && $phone !== '') {
            $order = Order::query()
                ->with(['orderItems.product', 'customer', 'address', 'traces', 'pickupStore', 'afterSales'])
                ->where('number', $number)
                ->where(function ($query) use ($phone): void {
                    $query->where('receiver_phone', $phone)
                        ->orWhereHas('customer', fn ($inner) => $inner->where('phone', $phone));
                })
                ->first();
        }

        if ($order) {
            ShopForumOrderActions::load($order);
        }

        return FrontView::page('front.shop.orders', [
            'number' => $number,
            'phone' => $phone,
            'order' => $order,
            'mine' => $mine,
            'status' => $status,
            'searched' => $request->filled('number') || $request->filled('phone'),
            'rmaReasons' => TableExists::has('shop_rma_reasons')
                ? ShopRmaReason::query()->visible()->orderBy('sort')->get()
                : collect(),
        ]);
    }

    public function orderShow(string $locale, string $number): View
    {
        $order = Order::query()
            ->with(['orderItems.product', 'customer', 'address', 'traces', 'afterSales', 'pickupStore'])
            ->where('number', $number)
            ->firstOrFail();

        abort_unless(ShopForumOrderActions::canAct($order), 404);
        ShopForumOrderActions::load($order);

        return FrontView::page('front.shop.order-show', [
            'order' => $order,
            'rmaReasons' => TableExists::has('shop_rma_reasons')
                ? ShopRmaReason::query()->visible()->orderBy('sort')->get()
                : collect(),
        ]);
    }

    public function checkoutSuccess(string $locale, string $number): View
    {
        $order = Order::query()
            ->with(['orderItems.product', 'customer', 'address', 'traces', 'afterSales', 'pickupStore'])
            ->where('number', $number)
            ->firstOrFail();

        abort_unless(ShopForumOrderActions::canAct($order), 404);
        ShopForumOrderActions::load($order);

        return FrontView::page('front.shop.checkout-success', [
            'order' => $order,
        ]);
    }

    public function cancelOrder(string $locale, string $number): RedirectResponse
    {
        $order = $this->ownedOrder($number);
        abort_unless(in_array($order->status, [OrderStatus::New, OrderStatus::Processing], true), 422);
        if (AppModules::hasForum()) {
            return ShopForumOrderActions::run('cancel', fn () => ShopAfterSales::cancelByBuyer($order), __('front.shop.order_cancelled'));
        }
        ShopCheckout::cancel($order);

        return back()->with('shop_ok', __('front.shop.order_cancelled'));
    }

    public function confirmOrder(string $locale, string $number): RedirectResponse
    {
        $order = $this->ownedOrder($number);
        abort_unless($order->status === OrderStatus::Shipped, 422);
        if (AppModules::hasForum()) {
            return ShopForumOrderActions::run('confirm', fn () => ShopOrderTransitions::confirm($order), __('front.shop.order_confirmed'));
        }
        $order->update(['status' => OrderStatus::Delivered]);
        ShopCheckout::addTrace($order, 'delivered', '已确认收货');
        ShopCheckout::rewardOnDelivered($order);

        return back()->with('shop_ok', __('front.shop.order_confirmed'));
    }

    public function payOrder(Request $request, string $locale, string $number): RedirectResponse
    {
        $order = $this->ownedOrder($number);
        abort_if($order->paid_at || $order->status === OrderStatus::Cancelled, 422);
        if (AppModules::hasForum()) {
            $data = $request->validate(['channel' => ['nullable', 'string', 'max:32']]);

            return ShopForumOrderActions::pay($order, $data['channel'] ?? null);
        }
        ShopCheckout::markPaidDemo($order);
        ShopCheckout::addTrace($order, 'paid', '演示支付已完成');

        return back()->with('shop_ok', __('front.shop.pay_ok'));
    }

    public function applyAfterSale(Request $request, string $locale, string $number): RedirectResponse
    {
        $order = $this->ownedOrder($number);
        $forum = AppModules::hasForum();
        if (! $forum) {
            abort_unless(in_array($order->status, [OrderStatus::Shipped, OrderStatus::Delivered], true), 422);
            abort_if(ShopAfterSale::query()->where('order_id', $order->id)->whereIn('status', ['pending', 'approved', 'returning'])->exists(), 422);
        }
        $data = $request->validate([
            'type' => ['required', 'in:refund,return'],
            'reason' => ['required', 'string', 'max:200'],
            'detail' => ['nullable', 'string', 'max:400'],
            ...($forum ? ['order_item_id' => ['nullable', 'integer', 'min:1']] : []),
        ]);
        if ($forum) {
            return ShopForumOrderActions::run('after_sale', fn () => ShopAfterSales::apply($order, $data), __('front.shop.after_sale_ok'));
        }

        ShopAfterSale::query()->create([
            'number' => 'AS'.now()->format('ymdHis').Str::upper(Str::random(3)),
            'order_id' => $order->id,
            'customer_id' => $order->customer_id,
            'type' => $data['type'],
            'status' => 'pending',
            'reason' => $data['reason'],
            'detail' => $data['detail'] ?? null,
            'amount' => $order->total_price,
        ]);

        return back()->with('shop_ok', __('front.shop.after_sale_ok'));
    }

    public function submitReturnExpress(Request $request, string $locale, string $number): RedirectResponse
    {
        $order = $this->ownedOrder($number);
        $forum = AppModules::hasForum();
        $saleId = $request->validate(['after_sale_id' => [$forum ? 'required' : 'nullable', 'integer', 'min:1']])['after_sale_id'] ?? null;
        $sale = ShopAfterSale::query()
            ->where('order_id', $order->id)
            ->when($saleId, fn ($query) => $query->whereKey((int) $saleId))
            ->where('type', 'return')
            ->whereIn('status', ['approved', 'returning'])
            ->latest('id')
            ->first();
        abort_unless($sale !== null, 422);
        $data = $request->validate([
            'return_express_company' => ['required', 'string', 'max:80'],
            'return_express_no' => ['required', 'string', 'max:80'],
        ]);
        if ($forum) {
            return ShopForumOrderActions::run('return', fn () => ShopOrderTransitions::submitReturn($sale, $data), __('front.shop.return_sent'));
        }
        $sale->forceFill([
            'return_express_company' => $data['return_express_company'],
            'return_express_no' => $data['return_express_no'],
            'returned_at' => now(),
            'status' => 'returning',
        ])->save();

        return back()->with('shop_ok', __('front.shop.return_sent'));
    }

    public function cancelAfterSale(string $locale, string $number, int $id): RedirectResponse
    {
        $order = $this->ownedOrder($number);
        $sale = ShopAfterSale::query()->where('order_id', $order->id)->whereKey($id)->firstOrFail();
        abort_unless($sale->status === 'pending', 422);
        if (AppModules::hasForum()) {
            return ShopForumOrderActions::run('after_sale_cancel', fn () => ShopOrderTransitions::cancelAfterSale($sale), __('front.shop.after_sale_cancelled'));
        }
        $sale->forceFill(['status' => 'cancelled'])->save();

        return back()->with('shop_ok', __('front.shop.after_sale_cancelled'));
    }

    public function review(Request $request, string $locale, string $number): RedirectResponse
    {
        $order = $this->ownedOrder($number);
        abort_unless($order->status === OrderStatus::Delivered, 422);
        $data = $request->validate([
            'product_id' => ['required', 'integer'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'content' => ['required', 'string', 'max:400'],
        ]);
        abort_unless($order->orderItems->contains('product_id', (int) $data['product_id']), 422);
        if (AppModules::hasForum()) {
            return ShopForumOrderActions::run('review', fn () => ShopReviews::submit($order, $data), __('front.shop.review_ok'));
        }
        abort_if(Comment::query()->where('order_id', $order->id)->where('commentable_id', $data['product_id'])->where('commentable_type', Product::class)->exists(), 422);

        Comment::query()->create([
            'customer_id' => $order->customer_id,
            'commentable_type' => Product::class,
            'commentable_id' => $data['product_id'],
            'order_id' => $order->id,
            'rating' => $data['rating'],
            'title' => '评价',
            'content' => $data['content'],
            'is_visible' => true,
        ]);

        return back()->with('shop_ok', __('front.shop.review_ok'));
    }

    private function ownedOrder(string $number): Order
    {
        $order = Order::query()->with('orderItems')->where('number', $number)->firstOrFail();
        abort_unless(ShopForumOrderActions::canAct($order), 404);

        return $order;
    }
}
