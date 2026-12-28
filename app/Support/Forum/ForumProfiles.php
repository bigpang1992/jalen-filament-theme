<?php

declare(strict_types=1);

namespace App\Support\Forum;

use App\Models\Forum\ForumGroup;
use App\Models\Forum\ForumProfile;
use App\Models\Shop\Customer;
use App\Support\ShopMember;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

final class ForumProfiles
{
    public const USERNAME_PATTERN = '/^[\p{L}\p{N}_-]{2,20}$/u';

    public static function current(): ?ForumProfile
    {
        $member = ShopMember::user();
        if (! $member || ! $member->isMember()) {
            return null;
        }

        return self::for($member);
    }

    public static function for(Customer $customer, ?string $username = null): ForumProfile
    {
        $loaded = $customer->relationLoaded('forumProfile') ? $customer->forumProfile : null;
        if ($loaded instanceof ForumProfile) {
            return $loaded;
        }

        $profile = ForumProfile::query()->with('group')->where('customer_id', $customer->id)->first()
            ?? self::create($customer, $username);
        $customer->setRelation('forumProfile', $profile);

        return $profile;
    }

    public static function updateSignature(ForumProfile $profile, ?string $signature): void
    {
        if ($profile->effectiveStatus() !== ForumProfile::ACTIVE) {
            ForumAccess::deny($profile->isBanned() ? 'banned' : 'muted');
        }
        $limitKey = 'forum-signature:'.$profile->customer_id;
        if (RateLimiter::tooManyAttempts($limitKey, 10)) {
            ForumAccess::fail('forum_common.too_frequent');
        }
        RateLimiter::hit($limitKey, 60);
        $text = trim((string) $signature);
        if ($text !== '') {
            $filtered = ForumFilter::apply($text);
            if ($filtered['review']) {
                ForumAccess::deny('sensitive');
            }
            $text = mb_substr($filtered['text'], 0, 120);
        }
        $profile->forceFill(['signature' => $text !== '' ? $text : null])->save();
    }

    public static function assertUsernameAllowed(string $username): void
    {
        if (! ForumFilter::isClean($username)) {
            ForumAccess::deny('sensitive');
        }
    }

    public static function isUsernameTaken(string $username): bool
    {
        return ForumProfile::query()->where('username', $username)->exists();
    }

    public static function levelFor(int $exp): ?ForumGroup
    {
        return ForumGroup::query()
            ->where('is_level', true)
            ->where('min_exp', '<=', max(0, $exp))
            ->orderByDesc('min_exp')
            ->orderBy('id')
            ->first();
    }

    public static function syncLevel(ForumProfile $profile): void
    {
        if ($profile->group_locked) {
            return;
        }
        $level = self::levelFor((int) $profile->exp);
        if ($level && (int) $profile->group_id !== (int) $level->id) {
            $profile->forceFill(['group_id' => $level->id])->save();
            $profile->setRelation('group', $level);
        }
    }

    /** 生效用户组：有效会员套餐指定的用户组优先于经验等级。 */
    public static function effectiveGroup(ForumProfile $profile): ?ForumGroup
    {
        $plan = ForumMemberships::activePlan((int) $profile->customer_id);
        if ($plan?->forumGroup) {
            return $plan->forumGroup;
        }

        return $profile->group;
    }

    public static function displayName(?Customer $customer): string
    {
        if (! $customer) {
            return (string) __('front.forum.unknown_user');
        }

        return (string) ($customer->forumProfile?->username ?: $customer->name);
    }

    private static function create(Customer $customer, ?string $username): ForumProfile
    {
        $name = $username !== null && $username !== '' ? $username : self::suggestUsername($customer);
        $attributes = [
            'customer_id' => $customer->id,
            'username' => $name,
            'group_id' => self::levelFor(0)?->id,
            'status' => ForumProfile::ACTIVE,
        ];

        try {
            $profile = ForumProfile::query()->create($attributes);
        } catch (UniqueConstraintViolationException $e) {
            $existing = ForumProfile::query()->where('customer_id', $customer->id)->first();
            if ($existing) {
                return $existing->load('group');
            }
            if ($username !== null && $username !== '') {
                throw $e;
            }
            $attributes['username'] = 'user'.$customer->id.Str::lower(Str::random(4));
            $profile = ForumProfile::query()->create($attributes);
        }

        return $profile->refresh()->load('group');
    }

    private static function suggestUsername(Customer $customer): string
    {
        $base = preg_replace('/[^\p{L}\p{N}_-]+/u', '', (string) $customer->name) ?? '';
        $base = mb_substr($base, 0, 14);
        if (mb_strlen($base) < 2 || ! ForumFilter::isClean($base)) {
            $base = 'user';
        }
        if (! self::isUsernameTaken($base)) {
            return $base;
        }

        return $base.$customer->id;
    }
}
