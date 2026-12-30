<?php

declare(strict_types=1);

namespace App\Support\Feedback;

use App\Support\Forum\ForumRegistration;

/** 前台表单字段的展示名称与输入类型，文案在 lang/{locale}/front_feedback.php。 */
final class FrontFields
{
    public const INTERNAL = [
        'idempotency_key', 'token', 'key', 'seckill_id', 'group_id', 'start_group', 'buy_now',
        'quote_id', 'draft_id', 'listed', 'after_sale_id', 'source', 'choice', ForumRegistration::HONEYPOT,
    ];

    public const SENSITIVE = ['password', 'password_confirmation', 'current_password', 'token', '_token', 'idempotency_key'];

    private const CHOICE = [
        'address_id', 'payment_method', 'channel', 'invoice_type', 'delivery_type', 'pickup_store_id',
        'type', 'order_item_id', 'product_id', 'sku_id', 'rating', 'board_id', 'type_id', 'option_id',
        'remove_attachments', 'action', 'target_board_id', 'ids', 'thread_id', 'color', 'muted', 'pm_policy',
    ];

    private const TOGGLE = ['confirm', 'is_default'];

    private const FILE = ['images', 'attachments'];

    private const ALIASES = [
        'credit_cost' => 'attachment_cost',
        'min_exp' => 'attachment_min_exp',
    ];

    private const CONTEXTS = [
        'front.shop.checkout.place' => 'shipping',
        'front.shop.addresses.save' => 'shipping',
        'front.shop.addresses.update' => 'shipping',
        'front.shop.order.after_sale' => 'after_sale',
        'front.forum.report' => 'report',
        'front.forum.my.messages.report' => 'report',
        'front.forum.store' => 'compose',
        'front.forum.update' => 'compose',
        'front.forum.drafts.store' => 'compose',
        'front.forum.reply' => 'reply',
        'front.forum.post.update' => 'reply',
        'front.forum.my.messages.send' => 'pm',
    ];

    public static function root(string $attribute): string
    {
        return explode('.', $attribute, 2)[0];
    }

    public static function isInternal(string $attribute): bool
    {
        return in_array(self::root($attribute), self::INTERNAL, true);
    }

    public static function isSensitive(string $attribute): bool
    {
        $root = self::root($attribute);

        return in_array($root, self::SENSITIVE, true) || str_contains($root, 'password');
    }

    public static function isChoice(string $attribute): bool
    {
        return in_array(self::root($attribute), self::CHOICE, true);
    }

    public static function isToggle(string $attribute): bool
    {
        return in_array(self::root($attribute), self::TOGGLE, true);
    }

    public static function isFile(string $attribute): bool
    {
        return in_array(self::root($attribute), self::FILE, true);
    }

    public static function has(string $attribute): bool
    {
        return self::find($attribute) !== null;
    }

    public static function label(string $attribute, ?string $context = null): string
    {
        $root = self::root($attribute);
        if ($context !== null) {
            $override = __('front_feedback.contexts.'.$context.'.'.$root);
            if (is_string($override) && ! str_starts_with($override, 'front_feedback.')) {
                return $override;
            }
        }

        return self::find($root) ?? (string) __('front_feedback.rules.fallback');
    }

    /** @param  array<string, mixed>  $data */
    public static function contextFor(?string $route, array $data = []): ?string
    {
        $context = self::CONTEXTS[(string) $route] ?? null;
        if ($route === 'front.shop.checkout.place' && ($data['delivery_type'] ?? null) === 'pickup') {
            return 'pickup';
        }

        return $context;
    }

    private static function find(string $attribute): ?string
    {
        $root = self::root($attribute);
        $key = 'front_feedback.fields.'.(self::ALIASES[$root] ?? $root);
        $label = __($key);

        return is_string($label) && $label !== $key ? $label : null;
    }
}
