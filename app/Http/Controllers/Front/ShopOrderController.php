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
use App\Support\ShopCart;
use App\Support\ShopCheckout;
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

        if ($request->filled('coupon_code')) {
            session(['shop_coupon' => strtoupper(trim((string) $request->query('coupon_code')))]);
        }
        if ($request->filled('points')) {
            session(['shop_points' => (int) $request->query('points')]);
        }
        if ($request->filled('delivery_type')) {
            session(['shop_delivery' => $request->query('delivery_type') === 'pickup' ? 'pickup' : 'express']);
        }

        $delivery = (string) session('shop_delivery', 'express');
        $quote = ShopCheckout::quote(session('shop_coupon'), (int) session('shop_points', 0), $delivery);
        $member = ShopMember::user();
        $addresses = $member ? $member->shopAddresses()->orderByDesc('is_default')->get() : collect();
        $default = $addresses->firstWhere('is_default', true) ?? $addresses->first();
        $stores = ShopPickupStore::query()->where('is_active', true)->orderBy('sort')->orderBy('id')->get();

        return view('front.shop.checkout', [
            'lines' => $lines,
            'quote' => $quote,
            'member' => $member,
            'addresses' => $addresses,
            'defaultAddress' => $default,
            'stores' => $stores,
            'delivery' => $delivery,
            'idempotencyKey' => ShopCheckout::issueIdempotencyKey(),
        ]);
    }

    public function placeOrder(Request $request): RedirectResponse
    {
        $member = ShopMember::user();
        $pickup = $request->input('delivery_type') === 'pickup';
        $data = $request->validate([
            'idempotency_key' => ['nullable', 'string', 'max:80'],
            'name' => [$pickup ? 'required' : 'required_without:address_id', 'nullable', 'string', 'max:80'],
            'phone' => [$pickup ? 'required' : 'required_without:address_id', 'nullable', 'string', 'max:40'],
            'email' => [$member ? 'nullable' : 'required', 'nullable', 'email', 'max:120'],
            'city' => [$pickup ? 'nullable' : 'required_without:address_id', 'nullable', 'string', 'max:80'],
            'street' => [$pickup ? 'nullable' : 'required_without:address_id', 'nullable', 'string', 'max:160'],
            'notes' => ['nullable', 'string', 'max:400'],
            'coupon_code' => ['nullable', 'string', 'max:40'],
            'points' => ['nullable', 'integer', 'min:0'],
            'payment_method' => ['nullable', 'in:cash_on_delivery,demo_online,wallet'],
            'invoice_type' => ['nullable', 'in:none,personal,company'],
            'invoice_title' => ['required_if:invoice_type,personal,company', 'nullable', 'string', 'max:120'],
            'invoice_tax_no' => ['required_if:invoice_type,company', 'nullable', 'string', 'max:40'],
            'address_id' => ['nullable', 'integer'],
            'delivery_type' => ['nullable', 'in:express,pickup'],
            'pickup_store_id' => [$pickup ? 'required' : 'nullable', 'integer'],
        ]);

        if ($member && ! empty($data['address_id'])) {
            $address = $member->shopAddresses()->whereKey($data['address_id'])->first();
            if ($address) {
                $data['name'] = $address->name;
                $data['phone'] = $address->phone;
                $data['city'] = $address->city;
                $data['street'] = $address->street;
            }
        }
        if ($member) {
            $data['email'] = $member->email;
            $data['name'] = $data['name'] ?: $member->name;
            $data['phone'] = $data['phone'] ?: $member->phone;
        }

        try {
            $order = ShopCheckout::place($data);
        } catch (ValidationException $e) {
            return back()->withInput()->with('shop_error', collect($e->errors())->flatten()->first());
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

        return view('front.shop.orders', [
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

        $allowed = session('shop_last_order') === $order->number
            || (ShopMember::id() && (int) $order->customer_id === (int) ShopMember::id());
        abort_unless($allowed, 404);

        return view('front.shop.order-show', [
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

        $allowed = session('shop_last_order') === $order->number
            || (ShopMember::id() && (int) $order->customer_id === (int) ShopMember::id());
        abort_unless($allowed, 404);

        return view('front.shop.checkout-success', [
            'order' => $order,
        ]);
    }

    public function cancelOrder(string $locale, string $number): RedirectResponse
    {
        $order = $this->ownedOrder($number);
        abort_unless(in_array($order->status, [OrderStatus::New, OrderStatus::Processing], true), 422);
        ShopCheckout::cancel($order);

        return back()->with('shop_ok', __('front.shop.order_cancelled'));
    }

    public function confirmOrder(string $locale, string $number): RedirectResponse
    {
        $order = $this->ownedOrder($number);
        abort_unless($order->status === OrderStatus::Shipped, 422);
        $order->update(['status' => OrderStatus::Delivered]);
        ShopCheckout::addTrace($order, 'delivered', '已确认收货');
        ShopCheckout::rewardOnDelivered($order);

        return back()->with('shop_ok', __('front.shop.order_confirmed'));
    }

    public function payOrder(string $locale, string $number): RedirectResponse
    {
        $order = $this->ownedOrder($number);
        abort_if($order->paid_at || $order->status === OrderStatus::Cancelled, 422);
        ShopCheckout::markPaidDemo($order);
        ShopCheckout::addTrace($order, 'paid', '演示支付已完成');

        return back()->with('shop_ok', __('front.shop.pay_ok'));
    }

    public function applyAfterSale(Request $request, string $locale, string $number): RedirectResponse
    {
        $order = $this->ownedOrder($number);
        abort_unless(in_array($order->status, [OrderStatus::Shipped, OrderStatus::Delivered], true), 422);
        abort_if(ShopAfterSale::query()->where('order_id', $order->id)->whereIn('status', ['pending', 'approved', 'returning'])->exists(), 422);
        $data = $request->validate([
            'type' => ['required', 'in:refund,return'],
            'reason' => ['required', 'string', 'max:200'],
            'detail' => ['nullable', 'string', 'max:400'],
        ]);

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
        $sale = ShopAfterSale::query()
            ->where('order_id', $order->id)
            ->where('type', 'return')
            ->whereIn('status', ['approved', 'returning'])
            ->latest('id')
            ->first();
        abort_unless($sale !== null, 422);
        $data = $request->validate([
            'return_express_company' => ['required', 'string', 'max:80'],
            'return_express_no' => ['required', 'string', 'max:80'],
        ]);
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
        $allowed = session('shop_last_order') === $order->number
            || (ShopMember::id() && (int) $order->customer_id === (int) ShopMember::id());
        abort_unless($allowed, 404);

        return $order;
    }
}
