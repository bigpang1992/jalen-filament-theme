<?php

namespace App\Http\Controllers\Front;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Shop\Order;
use App\Models\Shop\Product;
use App\Models\Shop\ProductCategory;
use App\Models\Shop\ProductSku;
use App\Models\Shop\ShopAfterSale;
use App\Models\Shop\ShopBanner;
use App\Models\Shop\ShopFavorite;
use App\Models\Shop\ShopGroup;
use App\Models\Shop\ShopSeckill;
use App\Support\ShopCart;
use App\Support\ShopCatalog;
use App\Support\ShopCheckout;
use App\Support\ShopMember;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ShopController extends Controller
{
    public function home(): View
    {
        $categories = $this->categories();
        $featured = $this->visibleProducts()->where('featured', true)->limit(8)->get();
        $newest = $this->visibleProducts()->orderByDesc('published_at')->orderByDesc('id')->limit(8)->get();
        $banners = ShopBanner::query()->where('is_visible', true)->orderBy('sort')->get();
        $seckills = ShopSeckill::query()->with('product')->where('is_active', true)->where('starts_at', '<=', now())->where('ends_at', '>=', now())->limit(4)->get();

        return view('front.shop.home', [
            'categories' => $categories,
            'featured' => $featured,
            'newest' => $newest,
            'banners' => $banners,
            'seckills' => $seckills,
        ]);
    }

    public function index(Request $request): View
    {
        $categorySlug = trim((string) $request->query('category', ''));
        $sort = trim((string) $request->query('sort', ''));
        $query = $this->visibleProducts()->with('productCategories');
        $active = null;

        if ($categorySlug !== '') {
            $active = ProductCategory::query()
                ->where('is_visible', true)
                ->where('slug', $categorySlug)
                ->firstOrFail();
            $query->whereHas('productCategories', fn ($inner) => $inner->where('product_categories.id', $active->id));
        }

        if ($sort === 'price_asc') {
            $query->orderBy('price');
        } elseif ($sort === 'price_desc') {
            $query->orderByDesc('price');
        } elseif ($sort === 'new') {
            $query->orderByDesc('published_at')->orderByDesc('id');
        } else {
            $query->orderByDesc('featured')->orderBy('name');
        }

        return view('front.shop.index', [
            'products' => $query->paginate(12)->withQueryString(),
            'categories' => $this->categories(),
            'category' => $active,
            'sort' => $sort,
        ]);
    }

    public function show(string $locale, string $slug): View
    {
        $product = $this->visibleProducts()->with(['productCategories', 'skus' => fn ($q) => $q->where('is_visible', true)])->where('slug', $slug)->firstOrFail();
        $related = $this->visibleProducts()
            ->where('id', '!=', $product->id)
            ->whereHas('productCategories', function ($query) use ($product): void {
                $query->whereIn('product_categories.id', $product->productCategories->pluck('id'));
            })
            ->limit(4)
            ->get();
        $seckill = ShopSeckill::query()->where('product_id', $product->id)->where('is_active', true)->where('starts_at', '<=', now())->where('ends_at', '>=', now())->first();
        $reviews = Comment::query()->where('commentable_type', Product::class)->where('commentable_id', $product->id)->where('is_visible', true)->latest()->limit(20)->get();
        $favorited = ShopMember::check() && ShopFavorite::query()->where('customer_id', ShopMember::id())->where('product_id', $product->id)->exists();
        $openGroups = ShopGroup::query()->where('product_id', $product->id)->where('status', 'open')->where('expires_at', '>', now())->latest()->limit(5)->get();

        return view('front.shop.show', [
            'product' => $product,
            'related' => $related,
            'seckill' => $seckill,
            'reviews' => $reviews,
            'favorited' => $favorited,
            'openGroups' => $openGroups,
        ]);
    }

    public function search(Request $request): View
    {
        $term = trim((string) $request->query('q', ''));
        $products = collect();
        if ($term !== '') {
            $products = $this->visibleProducts()
                ->where(function ($query) use ($term): void {
                    $query->where('name', 'like', '%'.$term.'%')
                        ->orWhere('description', 'like', '%'.$term.'%')
                        ->orWhere('sku', 'like', '%'.$term.'%');
                })
                ->paginate(12)
                ->withQueryString();
        }

        return view('front.shop.search', [
            'term' => $term,
            'products' => $products,
            'categories' => $this->categories(),
        ]);
    }

    public function cart(): View
    {
        return view('front.shop.cart', [
            'lines' => ShopCart::lines(),
            'subtotal' => ShopCart::subtotal(),
            'shipping' => ShopCart::shipping(),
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
        ]);

        $product = $this->visibleProducts()->with('skus')->whereKey($data['product_id'])->firstOrFail();
        $sku = null;
        if ($product->skus->where('is_visible', true)->isNotEmpty()) {
            $sku = $product->skus->firstWhere('id', (int) ($data['sku_id'] ?? 0));
            if (! $sku || ! $sku->is_visible) {
                return back()->with('shop_error', __('front.shop.pick_sku'));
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
        if ($stock < 1 && ! $product->backorder) {
            return back()->with('shop_error', __('front.shop.sold_out'));
        }

        ShopCart::add($product, (int) ($data['qty'] ?? 1), $sku, $seckill, $groupId);

        return back()->with('shop_ok', __('front.shop.added'));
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

    public function checkout(Request $request): View|RedirectResponse
    {
        $lines = ShopCart::lines();
        if ($lines->isEmpty()) {
            return redirect()->route('front.shop.cart')->with('shop_error', __('front.shop.cart_empty'));
        }

        if ($request->filled('coupon_code')) {
            session(['shop_coupon' => strtoupper(trim((string) $request->query('coupon_code')))]);
        }
        if ($request->filled('points')) {
            session(['shop_points' => (int) $request->query('points')]);
        }

        $quote = ShopCheckout::quote(session('shop_coupon'), (int) session('shop_points', 0));
        $member = ShopMember::user();
        $addresses = $member ? $member->shopAddresses()->orderByDesc('is_default')->get() : collect();
        $default = $addresses->firstWhere('is_default', true) ?? $addresses->first();

        return view('front.shop.checkout', [
            'lines' => $lines,
            'quote' => $quote,
            'member' => $member,
            'addresses' => $addresses,
            'defaultAddress' => $default,
        ]);
    }

    public function placeOrder(Request $request): RedirectResponse
    {
        $member = ShopMember::user();
        $data = $request->validate([
            'name' => ['required_without:address_id', 'nullable', 'string', 'max:80'],
            'phone' => ['required_without:address_id', 'nullable', 'string', 'max:40'],
            'email' => [$member ? 'nullable' : 'required', 'nullable', 'email', 'max:120'],
            'city' => ['required_without:address_id', 'nullable', 'string', 'max:80'],
            'street' => ['required_without:address_id', 'nullable', 'string', 'max:160'],
            'notes' => ['nullable', 'string', 'max:400'],
            'coupon_code' => ['nullable', 'string', 'max:40'],
            'points' => ['nullable', 'integer', 'min:0'],
            'payment_method' => ['nullable', 'in:cash_on_delivery,demo_online'],
            'invoice_type' => ['nullable', 'in:none,personal,company'],
            'invoice_title' => ['nullable', 'string', 'max:120'],
            'invoice_tax_no' => ['nullable', 'string', 'max:40'],
            'address_id' => ['nullable', 'integer'],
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

        ShopCart::clear();
        session(['shop_last_order' => $order->number]);

        return redirect()->route('front.shop.order', ['number' => $order->number])
            ->with('shop_ok', __('front.shop.order_ok'));
    }

    public function orders(Request $request): View
    {
        $member = ShopMember::user();
        $mine = $member
            ? Order::query()->with(['orderItems.product'])->where('customer_id', $member->id)->latest()->paginate(10)
            : null;

        $number = trim((string) $request->query('number', session('shop_last_order', '')));
        $phone = trim((string) $request->query('phone', ''));
        $order = null;
        if ($number !== '' && $phone !== '') {
            $order = Order::query()
                ->with(['orderItems.product', 'customer', 'address', 'traces'])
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
            'searched' => $request->filled('number') || $request->filled('phone'),
        ]);
    }

    public function orderShow(string $locale, string $number): View
    {
        $order = Order::query()
            ->with(['orderItems.product', 'customer', 'address', 'traces', 'afterSales'])
            ->where('number', $number)
            ->firstOrFail();

        $allowed = session('shop_last_order') === $order->number
            || (ShopMember::id() && (int) $order->customer_id === (int) ShopMember::id());
        abort_unless($allowed, 404);

        return view('front.shop.order-show', [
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
        abort_if(ShopAfterSale::query()->where('order_id', $order->id)->whereIn('status', ['pending', 'approved'])->exists(), 422);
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

    public function seckills(): View
    {
        return view('front.shop.seckills', [
            'seckills' => ShopSeckill::query()->with('product')->where('is_active', true)->orderBy('starts_at')->get(),
        ]);
    }

    public function groupShow(string $locale, string $number): View
    {
        $group = ShopGroup::query()->with(['product', 'members'])->where('number', $number)->firstOrFail();

        return view('front.shop.group', [
            'group' => $group,
        ]);
    }

    public function help(): View
    {
        return view('front.shop.help');
    }

    private function ownedOrder(string $number): Order
    {
        $order = Order::query()->with('orderItems')->where('number', $number)->firstOrFail();
        $allowed = session('shop_last_order') === $order->number
            || (ShopMember::id() && (int) $order->customer_id === (int) ShopMember::id());
        abort_unless($allowed, 404);

        return $order;
    }

    private function visibleProducts()
    {
        return Product::query()
            ->with('productCategories')
            ->where('is_visible', true);
    }

    private function categories()
    {
        return ProductCategory::query()
            ->where('is_visible', true)
            ->orderBy('position')
            ->get();
    }
}
