<?php

declare(strict_types=1);

namespace App\Support\Forum;

use App\Enums\OrderStatus;
use App\Enums\ProductKind;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumThread;
use App\Models\Forum\ForumThreadPurchase;
use App\Models\Shop\Customer;
use App\Models\Shop\OrderItem;
use App\Models\Shop\Product;
use App\Support\Shop\Payment\ShopPayments;
use App\Support\ShopCart;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/** 付费帖挂一个不在商城列表展示的商品，复用结算、支付与退款流程。 */
final class ForumPaidThreads
{
    private const STOCK = 1000000;

    public const PRICE_CEILING = 100000;

    public static function canSell(ForumProfile $profile): bool
    {
        return ForumSettings::bool('paid_thread_enabled') && (int) $profile->exp >= ForumSettings::int('paid_thread_min_exp');
    }

    public static function assertCanSell(ForumProfile $profile, float $price): void
    {
        if (! self::canSell($profile)) {
            ForumAccess::deny('paid_disabled');
        }
        self::assertPriceCap($price);
    }

    public static function syncProduct(ForumThread $thread): void
    {
        if (! $thread->isPaid()) {
            return;
        }

        $product = $thread->paid_product_id ? Product::query()->find($thread->paid_product_id) : null;
        $product ??= new Product([
            'slug' => 'forum-thread-'.$thread->id,
            'sku' => 'FORUMTHREAD'.$thread->id,
            'qty' => self::STOCK,
            'is_visible' => false,
            'type' => 'downloadable',
            'requires_shipping' => false,
            'published_at' => today(),
            'product_kind' => ProductKind::PaidThread->value,
        ]);
        $product->fill([
            'name' => $thread->title,
            'price' => $thread->price,
            'description' => e((string) $thread->excerpt),
        ])->save();

        if ((int) $thread->paid_product_id !== (int) $product->id) {
            $thread->forceFill(['paid_product_id' => $product->id])->save();
        }
    }

    public static function startCheckout(ForumProfile $profile, ForumThread $thread): void
    {
        if ($profile->isBanned()) {
            ForumAccess::deny('banned');
        }
        self::assertBuyable($profile, $thread);
        self::syncProduct($thread);
        $product = Product::query()->findOrFail($thread->paid_product_id);
        $key = ShopCart::lineKey((int) $product->id, null, null, null);
        ShopCart::update($key, 0);
        ShopCart::add($product);
        ShopCart::selectOnly($key);
    }

    /**
     * 与改价、编辑保持一致的加锁顺序：先按 ID 锁主题，再动商品。
     *
     * @param  list<int>  $productIds
     */
    public static function lockForProducts(array $productIds): void
    {
        if ($productIds === []) {
            return;
        }
        $ids = ForumThread::query()->whereIn('paid_product_id', $productIds)->orderBy('id')->pluck('id')->all();
        if ($ids !== []) {
            ForumThread::query()->whereKey($ids)->orderBy('id')->lockForUpdate()->pluck('id');
        }
    }

    public static function threadForProduct(Product $product): ?ForumThread
    {
        return ForumThread::query()->where('paid_product_id', $product->id)->first();
    }

    public static function assertPurchasable(Customer $customer, Product $product): void
    {
        $thread = self::threadForProduct($product) ?? ForumAccess::deny('not_found');
        self::assertBuyable(ForumProfiles::for($customer), $thread);
        if (round((float) $product->price, 2) !== round((float) $thread->price, 2)) {
            ForumAccess::fail('forum_commerce.error_price_changed');
        }
    }

    /** 同一买家对同一付费帖只允许存在一笔未支付订单。 */
    public static function assertNoPendingOrder(int $customerId, int $productId, int $exceptOrderId): void
    {
        $pending = OrderItem::query()
            ->where('product_id', $productId)
            ->where('order_id', '!=', $exceptOrderId)
            ->whereHas('order', fn (Builder $order) => $order
                ->where('customer_id', $customerId)
                ->whereNull('paid_at')
                ->where('status', '!=', OrderStatus::Cancelled->value))
            ->exists();
        if ($pending) {
            ForumAccess::fail('forum_commerce.error_pending_order');
        }
    }

    public static function grant(Customer $buyer, Product $product, OrderItem $item, float $paidAmount): ForumThreadPurchase
    {
        $existing = ForumThreadPurchase::query()->where('order_item_id', $item->id)->first();
        if ($existing) {
            return $existing;
        }

        $thread = ForumThread::query()->where('paid_product_id', $product->id)->lockForUpdate()->first() ?? ForumAccess::deny('not_found');
        if (! $thread->isPublished() || ! $thread->isPaid()) {
            ForumAccess::deny('not_found');
        }
        if ($thread->paid_unlisted) {
            ForumAccess::fail('forum_commerce.error_unlisted');
        }
        $owned = ForumThreadPurchase::query()
            ->where('thread_id', $thread->id)
            ->where('customer_id', $buyer->id)
            ->whereNull('revoked_at')
            ->exists();
        if ($owned) {
            ForumAccess::deny('already_unlocked');
        }

        $share = ShopPayments::isUnbackedDemo($item->order) ? 0.0 : round($paidAmount * ForumSettings::int('paid_thread_author_percent') / 100, 2);
        $purchase = ForumThreadPurchase::query()->create([
            'thread_id' => $thread->id,
            'customer_id' => $buyer->id,
            'author_id' => $thread->customer_id,
            'order_id' => $item->order_id,
            'order_item_id' => $item->id,
            'amount' => $paidAmount,
            'author_share' => $share,
        ]);

        ForumAuthorIncome::pay($purchase);
        ForumNotifier::send((int) $thread->customer_id, ForumNotifier::PURCHASED, (int) $buyer->id, (int) $thread->id);

        return $purchase;
    }

    public static function revokeForOrder(int $orderId): void
    {
        self::revoke(ForumThreadPurchase::query()->where('order_id', $orderId));
    }

    /** @param  list<int>  $itemIds */
    public static function revokeForItems(array $itemIds): void
    {
        if ($itemIds !== []) {
            self::revoke(ForumThreadPurchase::query()->whereIn('order_item_id', $itemIds));
        }
    }

    public static function assertEditablePrice(ForumProfile $profile, ForumThread $locked, float $price): void
    {
        if (round((float) $locked->price, 2) === round($price, 2)) {
            return;
        }
        if (self::isAdminUnlisted($locked)) {
            ForumAccess::fail('forum_commerce.error_admin_unlisted');
        }
        if ($price > 0) {
            self::assertCanSell($profile, $price);
        }
    }

    public static function isAdminUnlisted(ForumThread $thread): bool
    {
        return (bool) $thread->paid_admin_unlisted;
    }

    /** $author 为空表示后台操作。 */
    public static function setListed(ForumThread $thread, bool $listed, ?ForumProfile $author = null): ForumThread
    {
        return DB::transaction(function () use ($thread, $listed, $author): ForumThread {
            $locked = self::lockManaged($thread, $author);
            if ($author && self::isAdminUnlisted($locked)) {
                ForumAccess::fail('forum_commerce.error_admin_unlisted');
            }
            if ($listed && $author) {
                self::assertCanSell($author, (float) $locked->price);
            }
            $locked->forceFill([
                'paid_unlisted' => ! $listed,
                'paid_admin_unlisted' => $author === null && ! $listed,
            ])->save();
            self::syncProduct($locked);

            return $locked;
        });
    }

    /** $author 为空表示后台操作。 */
    public static function reprice(ForumThread $thread, float $price, ?ForumProfile $author = null): ForumThread
    {
        $price = round($price, 2);
        if ($price < 0.01 || $price > self::PRICE_CEILING) {
            ForumAccess::fail('forum_commerce.error_price_invalid');
        }

        return DB::transaction(function () use ($thread, $price, $author): ForumThread {
            $locked = self::lockManaged($thread, $author);
            if ($author && self::isAdminUnlisted($locked)) {
                ForumAccess::fail('forum_commerce.error_admin_unlisted');
            }
            $author ? self::assertCanSell($author, $price) : self::assertPriceCap($price);
            $locked->forceFill(['price' => $price])->save();
            self::syncProduct($locked);

            return $locked;
        });
    }

    /** @return array{total: float, revoked: float, count: int} */
    public static function earningsSummary(int $authorId): array
    {
        $row = ForumThreadPurchase::query()
            ->where('author_id', $authorId)
            ->selectRaw('COALESCE(SUM(CASE WHEN revoked_at IS NULL THEN author_share ELSE 0 END), 0) AS total')
            ->selectRaw('COALESCE(SUM(CASE WHEN revoked_at IS NOT NULL THEN author_share ELSE 0 END), 0) AS revoked')
            ->selectRaw('SUM(CASE WHEN revoked_at IS NULL THEN 1 ELSE 0 END) AS sold')
            ->toBase()
            ->first();

        return [
            'total' => round((float) ($row->total ?? 0), 2),
            'revoked' => round((float) ($row->revoked ?? 0), 2),
            'count' => (int) ($row->sold ?? 0),
        ];
    }

    /** @return LengthAwarePaginator<int, ForumThreadPurchase> */
    public static function listEarnings(int $authorId): LengthAwarePaginator
    {
        return ForumThreadPurchase::query()
            ->where('author_id', $authorId)
            ->with(['thread:id,title,status', 'customer.forumProfile'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20);
    }

    private static function assertBuyable(ForumProfile $profile, ForumThread $thread): void
    {
        if (! $thread->isPaid() || ! $thread->isPublished() || ! ForumAccess::canOpenThread($profile, $thread)) {
            ForumAccess::deny('not_found');
        }
        if (! ForumAccess::meetsReadExp($profile, $thread)) {
            ForumAccess::fail('forum_commerce.error_read_exp', ['exp' => (int) $thread->read_exp]);
        }
        if (ForumAccess::canReadBody($profile, $thread)) {
            ForumAccess::deny('already_unlocked');
        }
        if ($thread->paid_unlisted) {
            ForumAccess::fail('forum_commerce.error_unlisted');
        }
    }

    private static function lockManaged(ForumThread $thread, ?ForumProfile $author): ForumThread
    {
        $locked = ForumThread::query()->lockForUpdate()->find($thread->id);
        if (! $locked || $locked->status === ForumThread::DELETED || ! $locked->isPaid()) {
            ForumAccess::deny('not_found');
        }
        if ($author === null) {
            return $locked;
        }
        if (! $locked->isOwnedBy((int) $author->customer_id)) {
            ForumAccess::deny('no_permission');
        }
        if ($author->effectiveStatus() !== ForumProfile::ACTIVE) {
            ForumAccess::deny($author->isBanned() ? 'banned' : 'muted');
        }
        $board = ForumBoards::find((int) $locked->board_id);
        if ($locked->is_closed && ! ($board && ForumAccess::isModerator($author, $board))) {
            ForumAccess::deny('closed');
        }

        return $locked;
    }

    public static function maxPrice(): int
    {
        $max = ForumSettings::int('paid_thread_max_price');

        return $max > 0 ? min($max, self::PRICE_CEILING) : self::PRICE_CEILING;
    }

    private static function assertPriceCap(float $price): void
    {
        if ($price > self::maxPrice()) {
            ForumAccess::deny('price_too_high');
        }
    }

    /** @param  Builder<ForumThreadPurchase>  $query */
    private static function revoke(Builder $query): void
    {
        $rows = $query->whereNull('revoked_at')->orderBy('author_id')->lockForUpdate()->get();
        if ($rows->isEmpty()) {
            return;
        }
        ForumThreadPurchase::query()->whereKey($rows->modelKeys())->update(['revoked_at' => now()]);
        foreach ($rows as $row) {
            ForumAuthorIncome::clawback($row);
        }
    }
}
