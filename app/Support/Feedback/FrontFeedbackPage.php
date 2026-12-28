<?php

declare(strict_types=1);

namespace App\Support\Feedback;

/** 在布局输出前统一注入提示与字段错误。 */
final class FrontFeedbackPage
{
    public const SLOT = '<!--jf-feedback-->';

    public const SLOT_WIDE = '<!--jf-feedback-wide-->';

    public static function render(string $content): string
    {
        $errors = FrontFeedback::errors();
        $flashes = FrontFeedback::flashes($errors);
        $submitted = FrontFeedback::submittedForm();
        $old = $submitted !== null ? FrontFeedback::oldInput() : [];

        $wide = str_contains($content, self::SLOT_WIDE);
        $slotted = $wide || str_contains($content, self::SLOT);
        if ($errors === [] && $flashes === [] && $old === []) {
            return $slotted ? str_replace([self::SLOT, self::SLOT_WIDE], '', $content) : $content;
        }

        $decorator = new FormDecorator;
        if ($errors !== [] || $old !== []) {
            $content = $decorator->decorate($content, $errors, $old, $submitted);
        }

        $block = ($errors === [] && $flashes === []) ? '' : view('front.partials.feedback', [
            'flashes' => $flashes,
            'items' => self::items($errors, $decorator->anchors, $content),
            'hint' => self::hint($errors, $content),
            'wide' => $wide || ! $slotted,
        ])->render();

        if (! $slotted) {
            return $block.$content;
        }

        $slot = $wide ? self::SLOT_WIDE : self::SLOT;
        $at = (int) strpos($content, $slot);
        $content = substr_replace($content, $block, $at, strlen($slot));

        return str_replace([self::SLOT, self::SLOT_WIDE], '', $content);
    }

    /**
     * @param  array<string, string>  $errors
     * @param  array<string, string>  $anchors
     * @return list<array{message: string, anchor: ?string}>
     */
    private static function items(array $errors, array $anchors, string $content): array
    {
        $items = [];
        $seen = [];
        foreach ($errors as $field => $message) {
            $anchor = $anchors[$field] ?? null;
            if ($anchor === null && isset($seen[$message])) {
                continue;
            }
            $seen[$message] = true;
            $at = $anchor === null ? -1 : (int) strpos($content, 'id="'.e($anchor).'"');
            $items[] = ['message' => $message, 'anchor' => $anchor, 'at' => $at];
        }
        usort($items, static fn (array $a, array $b): int => $a['at'] <=> $b['at']);

        return array_map(static fn (array $item): array => ['message' => $item['message'], 'anchor' => $item['anchor']], $items);
    }

    /** @param  array<string, string>  $errors */
    private static function hint(array $errors, string $content): ?string
    {
        if (! request()->routeIs('front.shop.checkout') || ! str_contains($content, 'name="address_id"')) {
            return null;
        }
        $missing = array_intersect(array_keys($errors), ['name', 'phone', 'city', 'street']);

        return $missing !== [] ? (string) __('front_feedback.ui.address_hint') : null;
    }
}
