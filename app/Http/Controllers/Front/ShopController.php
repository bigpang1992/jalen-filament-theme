<?php

namespace App\Http\Controllers\Front;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Shop\Brand;
use App\Models\Shop\Order;
use App\Models\Shop\Product;
use App\Models\Shop\ProductCategory;
use App\Models\Shop\ProductSku;
use App\Models\Shop\ShopAfterSale;
use App\Models\Shop\ShopAttribute;
use App\Models\Shop\ShopArticle;
use App\Models\Shop\ShopBanner;
use App\Models\Shop\ShopCoupon;
use App\Models\Shop\ShopFavorite;
use App\Models\Shop\ShopGroup;
use App\Models\Shop\ShopPickupStore;
use App\Models\Shop\ShopProductAttribute;
use App\Models\Shop\ShopRmaReason;
use App\Models\Shop\ShopSeckill;
use App\Support\ShopCart;
use App\Support\ShopCatalog;
use App\Support\ShopCheckout;
use App\Support\ShopMember;
use App\Support\ShopRecent;
use App\Support\TableExists;
use Illuminate\Support\Facades\Schema;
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
        $hot = $this->visibleProducts()->orderByDesc('sales_count')->orderByDesc('featured')->limit(8)->get();
        $featured = $this->visibleProducts()->where('featured', true)->limit(8)->get();
        $newest = $this->visibleProducts()->orderByDesc('published_at')->orderByDesc('id')->limit(8)->get();
        $banners = ShopBanner::query()->where('is_visible', true)->orderBy('sort')->get();
        $brands = Brand::query()->where('is_visible', true)->orderBy('position')->orderBy('name')->get();
        $seckills = ShopSeckill::query()->with('product')->where('is_active', true)->where('starts_at', '<=', now())->where('ends_at', '>=', now())->limit(4)->get();
        $groups = $this->visibleProducts()->where('group_enabled', true)->limit(4)->get();
        $news = ShopArticle::query()->visible()->where('kind', 'news')->orderByDesc('published_at')->limit(4)->get();
        $floors = $categories->map(function (ProductCategory $category) {
            $ids = $category->children->pluck('id')->push($category->id);

            return [
                'category' => $category,
                'products' => $this->visibleProducts()
                    ->whereHas('productCategories', fn ($query) => $query->whereIn('product_categories.id', $ids))
                    ->orderByDesc('featured')
                    ->orderByDesc('id')
                    ->limit(4)
                    ->get(),
            ];
        })->filter(fn (array $floor): bool => $floor['products']->isNotEmpty());

        return view('front.shop.home', [
            'categories' => $categories,
            'hot' => $hot,
            'featured' => $featured,
            'newest' => $newest,
            'banners' => $banners,
            'seckills' => $seckills,
            'groups' => $groups,
            'news' => $news,
            'floors' => $floors,
            'brands' => $brands,
        ]);
    }

    public function index(Request $request): View
    {
        $categorySlug = trim((string) $request->query('category', ''));
        $brandSlug = trim((string) $request->query('brand', ''));
        $sort = trim((string) $request->query('sort', ''));
        $attrFilters = $this->attributeFilters($request);
        $query = $this->visibleProducts()->with(['productCategories', 'brand']);
        $facet = $this->visibleProducts();
        $active = null;
        $brand = null;

        if ($categorySlug !== '') {
            $active = ProductCategory::query()
                ->where('is_visible', true)
                ->where('slug', $categorySlug)
                ->with(['children' => fn ($query) => $query->where('is_visible', true)])
                ->firstOrFail();
            $ids = $active->children()->where('is_visible', true)->pluck('id')->push($active->id);
            $query->whereHas('productCategories', fn ($inner) => $inner->whereIn('product_categories.id', $ids));
            $facet->whereHas('productCategories', fn ($inner) => $inner->whereIn('product_categories.id', $ids));
        }

        if ($brandSlug !== '') {
            $brand = Brand::query()->where('is_visible', true)->where('slug', $brandSlug)->firstOrFail();
            $query->where('brand_id', $brand->id);
            $facet->where('brand_id', $brand->id);
        }

        foreach ($attrFilters as $attributeId => $value) {
            $query->whereHas('productAttributes', function ($inner) use ($attributeId, $value): void {
                $inner->where('shop_attribute_id', $attributeId)->where('value', $value);
            });
        }

        if ($sort === 'price_asc') {
            $query->orderBy('price');
        } elseif ($sort === 'price_desc') {
            $query->orderByDesc('price');
        } elseif ($sort === 'new') {
            $query->orderByDesc('published_at')->orderByDesc('id');
        } elseif ($sort === 'hot') {
            $query->orderByDesc('sales_count')->orderByDesc('id');
        } elseif ($sort === 'pick') {
            $query->where('featured', true)->orderByDesc('id');
        } elseif ($sort === 'name_asc') {
            $query->orderBy('name');
        } elseif ($sort === 'name_desc') {
            $query->orderByDesc('name');
        } elseif ($sort === 'sales_asc') {
            $query->orderBy('sales_count')->orderBy('id');
        } else {
            $query->orderByDesc('featured')->orderBy('name');
        }

        return view('front.shop.index', [
            'products' => $query->paginate(12)->withQueryString(),
            'categories' => $this->categories(),
            'category' => $active,
            'brand' => $brand,
            'brands' => Brand::query()->where('is_visible', true)->orderBy('name')->get(),
            'sort' => $sort,
            'attrFilters' => $attrFilters,
            'filterAttributes' => $this->listingFilterAttributes($facet->pluck('id')->all()),
        ]);
    }

    public function show(string $locale, string $slug): View
    {
        $product = $this->visibleProducts()->with([
            'productCategories',
            'brand',
            'skus' => fn ($q) => $q->where('is_visible', true),
            'productAttributes.attribute',
        ])->where('slug', $slug)->firstOrFail();
        ShopRecent::remember((int) $product->id);
        if (Schema::hasColumn('products', 'view_count')) {
            $product->increment('view_count');
        }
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
        $coupons = ShopCoupon::query()->where('is_active', true)->latest()->limit(3)->get()->filter(fn (ShopCoupon $coupon): bool => $coupon->isOpen())->values();

        return view('front.shop.show', [
            'product' => $product,
            'related' => $related,
            'seckill' => $seckill,
            'reviews' => $reviews,
            'favorited' => $favorited,
            'openGroups' => $openGroups,
            'coupons' => $coupons,
            'gallery' => \App\Support\ShopPlaceholder::gallery($product),
            'recent' => ShopRecent::products((int) $product->id),
        ]);
    }

    public function search(Request $request): View
    {
        $term = trim((string) $request->query('q', ''));
        $products = collect();
        if ($term !== '') {
            $translated = ShopCatalog::matchingProductSlugs($term);
            $products = $this->visibleProducts()
                ->where(function ($query) use ($term, $translated): void {
                    $query->where('name', 'like', '%'.$term.'%')
                        ->orWhere('description', 'like', '%'.$term.'%')
                        ->orWhere('sku', 'like', '%'.$term.'%');
                    if ($translated !== []) {
                        $query->orWhereIn('slug', $translated);
                    }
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
        $quote = ShopCheckout::quote();

        return view('front.shop.cart', [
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
        ]);
    }

    public function placeOrder(Request $request): RedirectResponse
    {
        $member = ShopMember::user();
        $pickup = $request->input('delivery_type') === 'pickup';
        $data = $request->validate([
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
        abort_unless($sale, 422);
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

    public function seckills(Request $request): View
    {
        $all = ShopSeckill::query()->with('product')->where('is_active', true)->orderBy('starts_at')->get();
        $slots = $all->groupBy(fn (ShopSeckill $row): string => ($row->starts_at?->format('Y-m-d H:i') ?? '').'|'.($row->ends_at?->format('Y-m-d H:i') ?? ''));
        $slot = (string) $request->query('slot', '');
        if ($slot === '' || ! $slots->has($slot)) {
            $live = $slots->first(fn ($rows): bool => $rows->contains(fn (ShopSeckill $row): bool => $row->isLive()));
            $slot = $live ? (string) $slots->search($live) : (string) ($slots->keys()->first() ?? '');
        }

        return view('front.shop.seckills', [
            'slots' => $slots,
            'slot' => $slot,
            'seckills' => $slot !== '' ? $slots->get($slot, collect()) : $all,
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
        return view('front.shop.help', [
            'articles' => ShopArticle::query()->visible()->where('kind', 'help')->orderBy('sort')->get(),
        ]);
    }

    public function helpShow(string $locale, string $slug): View
    {
        $article = ShopArticle::query()->visible()->where('kind', 'help')->where('slug', $slug)->firstOrFail();

        return view('front.shop.article', ['article' => $article]);
    }

    public function news(): View
    {
        return view('front.shop.news', [
            'articles' => ShopArticle::query()->visible()->where('kind', 'news')->orderByDesc('published_at')->paginate(10),
        ]);
    }

    public function newsShow(string $locale, string $slug): View
    {
        $article = ShopArticle::query()->visible()->where('kind', 'news')->where('slug', $slug)->firstOrFail();

        return view('front.shop.article', ['article' => $article]);
    }

    public function brands(): View
    {
        $brands = Brand::query()->where('is_visible', true)->orderBy('name')->get();
        $groups = $brands->groupBy(function (Brand $brand): string {
            $letter = strtoupper(substr((string) $brand->slug, 0, 1));

            return preg_match('/^[A-Z]$/', $letter) ? $letter : '#';
        })->sortKeys();

        return view('front.shop.brands', [
            'groups' => $groups,
        ]);
    }

    public function brandShow(string $locale, string $slug): View
    {
        $brand = Brand::query()->where('is_visible', true)->where('slug', $slug)->firstOrFail();
        $products = $this->visibleProducts()->where('brand_id', $brand->id)->orderByDesc('featured')->paginate(12);

        return view('front.shop.brand-show', [
            'brand' => $brand,
            'products' => $products,
        ]);
    }

    public function pageShow(string $locale, string $slug): View
    {
        $article = ShopArticle::query()->visible()->where('kind', 'page')->where('slug', $slug)->firstOrFail();

        return view('front.shop.article', ['article' => $article]);
    }

    public function couponCenter(): View
    {
        return view('front.shop.coupon-center', [
            'coupons' => ShopCoupon::query()->where('is_active', true)->latest()->get(),
            'memberId' => ShopMember::id(),
        ]);
    }

    public function groups(): View
    {
        return view('front.shop.groups', [
            'products' => $this->visibleProducts()->where('group_enabled', true)->paginate(12),
        ]);
    }

    /**
     * @return array<int, string>
     */
    private function attributeFilters(Request $request): array
    {
        $raw = $request->query('attr', []);
        if (! is_array($raw) || ! TableExists::has('shop_attributes') || ! Schema::hasColumn('shop_attributes', 'is_filterable')) {
            return [];
        }

        $allowed = ShopAttribute::query()->filterable()->pluck('id')->all();
        $filters = [];
        foreach ($raw as $id => $value) {
            $attributeId = (int) $id;
            $text = trim((string) $value);
            if ($attributeId > 0 && $text !== '' && in_array($attributeId, $allowed, true)) {
                $filters[$attributeId] = mb_substr(ShopCatalog::attrStoredValue($text), 0, 160);
            }
        }

        return $filters;
    }

    /**
     * @param  list<int>  $productIds
     */
    private function listingFilterAttributes(array $productIds)
    {
        if ($productIds === [] || ! TableExists::has('shop_attributes') || ! Schema::hasColumn('shop_attributes', 'is_filterable')) {
            return collect();
        }

        $attributes = ShopAttribute::query()
            ->filterable()
            ->orderBy('sort')
            ->orderBy('id')
            ->get();
        if ($attributes->isEmpty()) {
            return collect();
        }

        $grouped = ShopProductAttribute::query()
            ->whereIn('shop_attribute_id', $attributes->pluck('id'))
            ->whereIn('product_id', $productIds)
            ->orderBy('value')
            ->get(['shop_attribute_id', 'value'])
            ->groupBy('shop_attribute_id');

        return $attributes
            ->map(function (ShopAttribute $attribute) use ($grouped): array {
                $values = collect($grouped->get($attribute->id, collect()))
                    ->pluck('value')
                    ->unique()
                    ->values();

                return [
                    'attribute' => $attribute,
                    'values' => $values,
                ];
            })
            ->filter(fn (array $row): bool => $row['values']->isNotEmpty())
            ->values();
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
            ->whereNull('parent_id')
            ->with(['children' => fn ($query) => $query->where('is_visible', true)->orderBy('position')])
            ->orderBy('position')
            ->get();
    }
}
