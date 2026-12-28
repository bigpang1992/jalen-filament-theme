<?php

declare(strict_types=1);

namespace App\Support\Forum;

use App\Models\Forum\ForumSetting;
use App\Support\TableExists;
use Illuminate\Support\Once;

final class ForumSettings
{
    public const REVIEW_OFF = 'off';

    public const REVIEW_THREADS = 'threads';

    public const REVIEW_ALL = 'all';

    /** @var array<string, bool|int|string> */
    public const DEFAULTS = [
        'review_mode' => self::REVIEW_OFF,
        'review_below_exp' => 0,
        'guest_can_view' => true,
        'checkin_enabled' => true,
        'poll_enabled' => true,
        'credit_thread' => 10,
        'credit_reply' => 2,
        'credit_checkin' => 5,
        'credit_digest' => 50,
        'credit_daily_cap' => 100,
        'exp_thread' => 10,
        'exp_reply' => 3,
        'exp_checkin' => 5,
        'exp_digest' => 30,
        'exp_order_per_yuan' => 1,
        'credit_clawback_on_delete' => true,
        'credit_redeem_enabled' => false,
        'credit_redeem_rate' => 100,
        'credit_redeem_max_percent' => 30,
        'paid_thread_enabled' => true,
        'paid_thread_min_exp' => 0,
        'paid_thread_max_price' => 500,
        'paid_thread_author_percent' => 70,
        'group_discount_enabled' => true,
        'pm_enabled' => false,
        'pm_min_exp' => 0,
        'pm_daily_limit' => 100,
        'pm_stranger_limit' => 3,
        'mention_limit' => 5,
        'online_minutes' => 15,
        'attachment_enabled' => true,
        'attachment_max_kb' => 5120,
        'attachment_max_files' => 3,
        'attachment_max_cost' => 100,
        'attachment_author_percent' => 100,
        'tag_limit' => 5,
        'draft_limit' => 20,
        'hide_enabled' => true,
        'read_exp_enabled' => true,
        'revision_limit' => 10,
        'rating_enabled' => true,
        'rating_min_exp' => 0,
        'rating_max' => 10,
        'rating_daily_limit' => 10,
        'bounty_enabled' => true,
        'bounty_max' => 500,
        'props_enabled' => true,
        'medals_enabled' => true,
        'code_refund_policy' => self::CODE_VOID,
        'digital_after_sale' => self::AFTER_SALE_UNVIEWED,
        'digital_after_sale_days' => 7,
        'order_timeout_minutes' => 30,
        'membership_remind_days' => 3,
    ];

    public const CODE_VOID = 'void';

    public const CODE_RESTOCK = 'restock';

    public const CODE_POLICIES = [self::CODE_VOID, self::CODE_RESTOCK];

    public const AFTER_SALE_NONE = 'none';

    public const AFTER_SALE_UNVIEWED = 'unviewed';

    public const AFTER_SALE_REVIEW = 'review';

    public const AFTER_SALE_POLICIES = [self::AFTER_SALE_NONE, self::AFTER_SALE_UNVIEWED, self::AFTER_SALE_REVIEW];

    /** 防止误配置造成过大的单次处理量。 @var array<string, int> */
    private const LIMITS = [
        'mention_limit' => 20,
        'tag_limit' => 10,
        'draft_limit' => 100,
        'revision_limit' => 50,
        'order_timeout_minutes' => 10080,
        'membership_remind_days' => 60,
        'digital_after_sale_days' => 365,
    ];

    /** @return array<string, bool|int|string> */
    public static function all(): array
    {
        return once(function (): array {
            if (! TableExists::has('forum_settings')) {
                return self::DEFAULTS;
            }
            $stored = ForumSetting::query()->orderBy('id')->first()?->data;

            return self::normalize(is_array($stored) ? $stored : []);
        });
    }

    public static function int(string $key): int
    {
        return (int) (self::all()[$key] ?? 0);
    }

    public static function bool(string $key): bool
    {
        return (bool) (self::all()[$key] ?? false);
    }

    public static function string(string $key): string
    {
        return (string) (self::all()[$key] ?? '');
    }

    /** @param  array<string, mixed>  $values */
    public static function save(array $values): void
    {
        $row = ForumSetting::query()->orderBy('id')->first() ?? new ForumSetting;
        $row->data = self::normalize([...self::all(), ...$values]);
        $row->save();
        Once::flush();
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, bool|int|string>
     */
    private static function normalize(array $values): array
    {
        $out = [];
        foreach (self::DEFAULTS as $key => $default) {
            $value = $values[$key] ?? $default;
            if (! is_scalar($value)) {
                $value = $default;
            }
            $out[$key] = match (true) {
                is_bool($default) => filter_var($value, FILTER_VALIDATE_BOOLEAN),
                is_int($default) => max(0, (int) $value),
                default => (string) $value,
            };
        }

        if (! in_array($out['review_mode'], [self::REVIEW_OFF, self::REVIEW_THREADS, self::REVIEW_ALL], true)) {
            $out['review_mode'] = self::REVIEW_OFF;
        }
        $out['credit_redeem_rate'] = max(1, $out['credit_redeem_rate']);
        $out['credit_redeem_max_percent'] = min(100, $out['credit_redeem_max_percent']);
        $out['paid_thread_author_percent'] = min(100, $out['paid_thread_author_percent']);
        $out['attachment_author_percent'] = min(100, $out['attachment_author_percent']);
        $out['attachment_max_kb'] = max(1, min(20480, $out['attachment_max_kb']));
        $out['attachment_max_files'] = min(10, $out['attachment_max_files']);
        $out['online_minutes'] = max(1, min(1440, $out['online_minutes']));
        foreach (self::LIMITS as $key => $max) {
            $out[$key] = min($max, $out[$key]);
        }
        if (! in_array($out['code_refund_policy'], self::CODE_POLICIES, true)) {
            $out['code_refund_policy'] = self::CODE_VOID;
        }
        if (! in_array($out['digital_after_sale'], self::AFTER_SALE_POLICIES, true)) {
            $out['digital_after_sale'] = self::AFTER_SALE_UNVIEWED;
        }

        return $out;
    }
}
