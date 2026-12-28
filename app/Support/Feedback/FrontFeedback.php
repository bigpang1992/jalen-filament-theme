<?php

declare(strict_types=1);

namespace App\Support\Feedback;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\ValidationException;

/** 汇总前台闪存提示与表单错误。 */
final class FrontFeedback
{
    public const SUCCESS = 'success';

    public const ERROR = 'error';

    public const WARNING = 'warning';

    public const INFO = 'info';

    public const FORM_KEY = 'jf_feedback_form';

    public const FIELD_KEY = 'jf_feedback_fields';

    private const FLASH = [
        'shop_ok' => self::SUCCESS,
        'forum_ok' => self::SUCCESS,
        'cms_ok' => self::SUCCESS,
        'landing_ok' => self::SUCCESS,
        'shop_error' => self::ERROR,
        'front_warning' => self::WARNING,
        'front_info' => self::INFO,
    ];

    /** 这些提示虽沿用成功闪存键，但内容需要用户留意，不自动消失。 */
    private const TONES = [
        'front.forum.pending_review' => self::INFO,
        'front.forum.guest_claim_sent' => self::INFO,
        'front.shop.reset_sent' => self::INFO,
        'forum_commerce.payment_pending' => self::INFO,
        'front.shop.cart_empty' => self::WARNING,
        'front.shop.cart_none_selected' => self::WARNING,
        'front.forum.error_digital_login' => self::WARNING,
        'forum_commerce.error_too_many' => self::WARNING,
    ];

    private const FORUM_FIELDS = [
        'front.forum.error_preview_required' => 'preview',
        'front.forum.error_price_too_high' => 'price',
        'front.forum.error_upload_failed' => 'images',
        'forum_common.body_too_long' => 'body',
        'forum_content.error_image_rewrite' => 'body',
        'forum_content.error_tag_invalid' => 'tags',
        'forum_content.error_attachment_invalid' => 'attachments',
        'forum_content.error_attachment_type' => 'attachments',
        'forum_play.error_username_invalid' => 'username',
        'forum_play.error_username_taken' => 'username',
        'forum_play.error_thread_required' => 'thread_id',
        'forum_play.error_thread_invalid' => 'thread_id',
        'forum_play.error_color' => 'color',
        'forum_play.error_qty' => 'qty',
        'forum_social.error_pm_empty' => 'body',
        'forum_social.error_reason_required' => 'reason',
        'forum_commerce.error_price_invalid' => 'price',
    ];

    /** 保留原有闪存键，同时把错误挂到对应输入框。 */
    public static function onField(RedirectResponse $response, string $field): RedirectResponse
    {
        $message = session('shop_error');
        if (is_string($message) && $message !== '') {
            $response->with(self::FIELD_KEY, [$field => $message]);
        }

        return $response;
    }

    public static function fromException(RedirectResponse $response, ValidationException $e): RedirectResponse
    {
        $fields = [];
        foreach ($e->errors() as $field => $messages) {
            $fields[(string) $field] = (string) ($messages[0] ?? '');
        }

        return $response
            ->with('shop_error', reset($fields) ?: '')
            ->with(self::FIELD_KEY, array_filter($fields));
    }

    /** @return array<string, string> field => message */
    public static function errors(): array
    {
        $out = [];
        $bag = session('errors');
        $messages = match (true) {
            $bag instanceof ViewErrorBag => $bag->getBag('default')->toArray(),
            $bag instanceof MessageBag => $bag->messages(),
            default => [],
        };
        foreach ($messages as $field => $list) {
            $out[FrontFields::root((string) $field)] ??= (string) ($list[0] ?? '');
        }

        $extra = session(self::FIELD_KEY);
        if (is_array($extra)) {
            foreach ($extra as $field => $message) {
                $out[FrontFields::root((string) $field)] ??= (string) $message;
            }
        }

        if (isset($out['forum'])) {
            $field = self::forumField($out['forum']);
            if ($field !== null && ! isset($out[$field])) {
                $out[$field] = $out['forum'];
                unset($out['forum']);
            }
        }

        return array_filter($out, static fn (string $message): bool => $message !== '');
    }

    private static function forumField(string $message): ?string
    {
        foreach (self::FORUM_FIELDS as $key => $field) {
            if ($message === __($key)) {
                return $field;
            }
        }

        return null;
    }

    /**
     * @param  array<string, string>  $errors
     * @return list<array{type: string, message: string}>
     */
    public static function flashes(array $errors): array
    {
        $out = [];
        foreach (self::FLASH as $key => $type) {
            $message = session($key);
            if (! is_string($message) || $message === '' || in_array($message, $errors, true)) {
                continue;
            }
            $out[] = ['type' => self::tone($message, $type), 'message' => $message];
        }

        return $out;
    }

    /** @return array<string, mixed> */
    public static function oldInput(): array
    {
        $input = session()->getOldInput();

        return array_filter($input, static fn (mixed $key): bool => ! FrontFields::isSensitive((string) $key), ARRAY_FILTER_USE_KEY);
    }

    public static function submittedForm(): ?string
    {
        $path = session(self::FORM_KEY);

        return is_string($path) && $path !== '' ? $path : null;
    }

    public static function path(string $url): string
    {
        return '/'.trim(rawurldecode((string) parse_url($url, PHP_URL_PATH)), '/');
    }

    private static function tone(string $message, string $default): string
    {
        foreach (self::TONES as $key => $tone) {
            if ($message === __($key)) {
                return $tone;
            }
        }

        return $default;
    }
}
