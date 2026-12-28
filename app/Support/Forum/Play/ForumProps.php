<?php

declare(strict_types=1);

namespace App\Support\Forum\Play;

use App\Enums\Forum\ForumPropAction;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumProp;
use App\Models\Forum\ForumPropLog;
use App\Models\Forum\ForumThread;
use App\Models\Forum\ForumUserProp;
use App\Support\Forum\ForumAccess;
use App\Support\Forum\ForumRewards;
use App\Support\Forum\ForumSettings;
use App\Support\Forum\Play\Props\PropEffects;
use App\Support\Forum\Play\Props\PropToken;
use App\Support\Forum\Play\Props\PropUsage;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

final class ForumProps
{
    public const MAX_QTY = 10;

    public static function isEnabled(): bool
    {
        return ForumSettings::bool('props_enabled');
    }

    public static function buy(ForumProfile $profile, int $propId, int $qty, string $token): ForumPropLog
    {
        self::assertUsable($profile);
        if ($qty < 1 || $qty > self::MAX_QTY) {
            ForumAccess::fail('forum_play.error_qty');
        }
        $customerId = (int) $profile->customer_id;
        $nonce = PropToken::verify($token, $customerId, ForumPropAction::Buy, $propId);

        return self::once($nonce, function () use ($customerId, $propId, $qty, $nonce): ForumPropLog {
            $member = self::lockMember($customerId);
            self::assertFresh($nonce);
            $prop = ForumProp::query()->active()->lockForUpdate()->find($propId);
            if (! $prop || PropEffects::of($prop) === null) {
                ForumAccess::fail('forum_play.error_prop_unavailable');
            }
            self::assertPurchasable($member, $prop, $qty);
            self::takeStock($prop, $qty);

            $cost = (int) $prop->price * $qty;
            ForumRewards::changeCredit($customerId, -$cost, ForumRewards::PROP, 'prop:buy:'.$nonce);
            self::addToBag($customerId, (int) $prop->id, $qty);

            return self::log($customerId, $prop, ForumPropAction::Buy, $qty, $cost, $nonce);
        });
    }

    public static function use(ForumProfile $profile, int $propId, string $token, ?int $threadId = null, ?string $color = null, ?string $username = null): ForumPropLog
    {
        self::assertUsable($profile);
        $customerId = (int) $profile->customer_id;
        $nonce = PropToken::verify($token, $customerId, ForumPropAction::Use, $propId);
        $prop = ForumProp::query()->find($propId);
        $effect = $prop ? PropEffects::of($prop) : null;
        if (! $prop || ! $effect) {
            ForumAccess::fail('forum_play.error_prop_unavailable');
        }
        $needsThread = $effect->target()->needsThread();
        if ($needsThread && ! $threadId) {
            ForumAccess::fail('forum_play.error_thread_required');
        }

        return self::once($nonce, function () use ($customerId, $prop, $effect, $needsThread, $threadId, $color, $username, $nonce): ForumPropLog {
            // 与管理流程保持相同的加锁顺序：先主题后会员。
            $thread = $needsThread ? ForumThread::query()->lockForUpdate()->find($threadId) : null;
            $member = self::lockMember($customerId);
            self::assertFresh($nonce);
            if ($needsThread) {
                self::assertOwnThread($member, $thread);
            }
            $taken = ForumUserProp::query()
                ->where(['customer_id' => $customerId, 'prop_id' => $prop->id])
                ->where('qty', '>=', 1)
                ->decrement('qty');
            if ($taken !== 1) {
                ForumAccess::fail('forum_play.error_prop_missing');
            }

            $detail = $effect->apply(new PropUsage($member, $prop, $thread, $color, $username));

            return self::log($customerId, $prop, ForumPropAction::Use, 1, 0, $nonce, $thread ? (int) $thread->id : null, $detail);
        });
    }

    /** @return Collection<int, ForumUserProp> */
    public static function bag(int $customerId, bool $threadOnly = false): Collection
    {
        return ForumUserProp::query()
            ->where('customer_id', $customerId)
            ->where('qty', '>', 0)
            ->when($threadOnly, fn (Builder $query) => $query->whereHas('prop', fn (Builder $prop) => $prop->whereIn('effect', PropEffects::threadEffects())))
            ->with('prop')
            ->orderBy('prop_id')
            ->limit(100)
            ->get()
            ->filter(fn (ForumUserProp $item): bool => $item->prop !== null && PropEffects::of($item->prop) !== null)
            ->values();
    }

    /** @return array<int, string> */
    public static function usableThreads(ForumProfile $profile): array
    {
        return ForumThread::query()
            ->published()
            ->where('customer_id', $profile->customer_id)
            ->where('is_closed', false)
            ->whereIn('board_id', ForumAccess::visibleBoardIds($profile))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(50)
            ->pluck('title', 'id')
            ->all();
    }

    public static function canApplyTo(ForumProfile $profile, ForumThread $thread): bool
    {
        return $thread->isOwnedBy((int) $profile->customer_id)
            && $thread->isPublished()
            && ! $thread->is_closed
            && $profile->effectiveStatus() === ForumProfile::ACTIVE;
    }

    private static function assertUsable(ForumProfile $profile): void
    {
        if (! self::isEnabled()) {
            ForumAccess::fail('forum_play.error_props_off');
        }
        if ($profile->isBanned()) {
            ForumAccess::deny('banned');
        }
        if ($profile->isMuted()) {
            ForumAccess::deny('muted');
        }
    }

    private static function lockMember(int $customerId): ForumProfile
    {
        $member = ForumProfile::query()->with('group')->where('customer_id', $customerId)->lockForUpdate()->first()
            ?? ForumAccess::deny('no_permission');
        self::assertUsable($member);

        return $member;
    }

    private static function assertPurchasable(ForumProfile $member, ForumProp $prop, int $qty): void
    {
        if ((int) $member->exp < (int) $prop->min_exp) {
            ForumAccess::fail('forum_play.error_prop_exp', ['n' => (int) $prop->min_exp]);
        }
        if ((int) $prop->daily_limit <= 0) {
            return;
        }
        $bought = (int) ForumPropLog::query()
            ->where(['customer_id' => $member->customer_id, 'prop_id' => $prop->id, 'action' => ForumPropAction::Buy->value])
            ->where('created_at', '>=', now()->startOfDay())
            ->sum('qty');
        if ($bought + $qty > (int) $prop->daily_limit) {
            ForumAccess::fail('forum_play.error_prop_daily', ['n' => (int) $prop->daily_limit]);
        }
    }

    private static function takeStock(ForumProp $prop, int $qty): void
    {
        if ($prop->stock === null) {
            return;
        }
        $taken = ForumProp::query()->whereKey($prop->id)->where('stock', '>=', $qty)->decrement('stock', $qty);
        if ($taken !== 1) {
            ForumAccess::fail('forum_play.error_stock');
        }
    }

    private static function addToBag(int $customerId, int $propId, int $qty): void
    {
        $key = ['customer_id' => $customerId, 'prop_id' => $propId];
        if (ForumUserProp::query()->where($key)->increment('qty', $qty) === 0) {
            ForumUserProp::query()->create([...$key, 'qty' => $qty]);
        }
    }

    private static function assertOwnThread(ForumProfile $member, ?ForumThread $thread): void
    {
        if (! $thread || ! self::canApplyTo($member, $thread) || ! ForumAccess::canOpenThread($member, $thread)) {
            ForumAccess::fail('forum_play.error_thread_invalid');
        }
    }

    private static function assertFresh(string $nonce): void
    {
        if (ForumPropLog::query()->where('request_token', $nonce)->exists()) {
            ForumAccess::fail('forum_play.error_duplicate');
        }
    }

    /** @param  Closure(): ForumPropLog  $callback */
    private static function once(string $nonce, Closure $callback): ForumPropLog
    {
        self::assertFresh($nonce);
        try {
            return DB::transaction($callback);
        } catch (UniqueConstraintViolationException $e) {
            self::assertFresh($nonce);
            throw $e;
        }
    }

    private static function log(int $customerId, ForumProp $prop, ForumPropAction $action, int $qty, int $cost, string $nonce, ?int $threadId = null, ?string $detail = null): ForumPropLog
    {
        return ForumPropLog::query()->create([
            'customer_id' => $customerId,
            'prop_id' => $prop->id,
            'effect' => $prop->effect,
            'action' => $action->value,
            'qty' => $qty,
            'cost' => $cost,
            'thread_id' => $threadId,
            'detail' => $detail !== null ? mb_substr($detail, 0, 255) : null,
            'request_token' => $nonce,
        ]);
    }
}
