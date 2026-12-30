<?php

declare(strict_types=1);

namespace App\Support\Shop;

use App\Contracts\ForumIdentityStatusPort;
use App\Contracts\TextModerationPort;
use App\Enums\OrderStatus;
use App\Models\Comment;
use App\Models\Shop\Order;
use App\Models\Shop\Product;
use App\Support\AppModules;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ShopReviews
{
    /** @param  array{product_id: int|string, rating: int|string, content: string}  $data */
    public static function submit(Order $order, array $data): Comment
    {
        $order->loadMissing('customer');
        if ($order->customer?->isMember() && AppModules::hasForum()) {
            app(ForumIdentityStatusPort::class)->assertCanReview($order->customer);
        }
        $filtered = app(TextModerationPort::class)->apply($data['content']);
        $productId = (int) $data['product_id'];

        return DB::transaction(function () use ($order, $data, $filtered, $productId): Comment {
            $locked = Order::query()->lockForUpdate()->find($order->id);
            if (! $locked || $locked->status !== OrderStatus::Delivered) {
                throw ValidationException::withMessages(['forum' => (string) __('forum_commerce.error_state_changed')]);
            }
            $exists = Comment::query()
                ->where('order_id', $order->id)
                ->where('commentable_type', Product::class)
                ->where('commentable_id', $productId)
                ->lockForUpdate()
                ->exists();
            if ($exists) {
                throw ValidationException::withMessages(['forum' => (string) __('forum_commerce.error_reviewed')]);
            }

            return Comment::query()->create([
                'customer_id' => $order->customer_id,
                'commentable_type' => Product::class,
                'commentable_id' => $productId,
                'order_id' => $order->id,
                'rating' => (int) $data['rating'],
                'title' => '评价',
                'content' => $filtered['text'],
                'is_visible' => ! $filtered['review'],
            ]);
        });
    }

    /**
     * @param  Collection<int, Comment>  $reviews
     * @return array<int, string> customer_id => 论坛用户名
     */
    public static function forumNames(Collection $reviews): array
    {
        if (! AppModules::hasForum() || $reviews->isEmpty()) {
            return [];
        }

        $ids = $reviews->pluck('customer_id')->filter()->unique()->map(static fn (mixed $id): int => (int) $id)->values()->all();

        return app(ForumIdentityStatusPort::class)->usernamesByCustomerIds($ids);
    }
}
