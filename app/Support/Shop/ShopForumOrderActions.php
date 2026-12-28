<?php

declare(strict_types=1);

namespace App\Support\Shop;

use App\Models\Shop\Order;
use App\Support\AppModules;
use App\Support\Feedback\FrontFeedback;
use App\Support\Shop\Payment\PaymentInitiation;
use App\Support\Shop\Payment\ShopPayments;
use App\Support\ShopCheckout;
use App\Support\ShopMember;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/** 论坛商城订单操作的响应封装与限流。 */
final class ShopForumOrderActions
{
    private const PER_MINUTE = 20;

    public static function canAct(Order $order): bool
    {
        $memberId = (int) ShopMember::id();
        if ($memberId > 0 && (int) $order->customer_id === $memberId) {
            return true;
        }
        if (session('shop_last_order') !== $order->number) {
            return false;
        }

        return ! AppModules::hasForum() || ! $order->customer?->isMember();
    }

    public static function load(Order $order): void
    {
        if (AppModules::hasForum()) {
            $order->load(['digitalDeliveries', 'afterSales.orderItem']);
        }
    }

    public static function replayCheckout(mixed $key): ?RedirectResponse
    {
        if (! AppModules::hasForum() || ! is_string($key) || $key === '' || strlen($key) > 80) {
            return null;
        }
        $order = ShopCheckout::findPlaced($key);
        if (! $order || ! self::canAct($order)) {
            return null;
        }

        return redirect()->route('front.shop.checkout.success', ['number' => $order->number])
            ->with('shop_ok', __('front.shop.order_ok'));
    }

    public static function pay(Order $order, ?string $channel): RedirectResponse
    {
        $initiation = null;
        $response = self::run('pay', function () use ($order, $channel, &$initiation): void {
            $initiation = ShopPayments::pay($order, (string) $channel, ShopMember::user());
        }, (string) __('front.shop.pay_ok'));

        return match (true) {
            ! $initiation instanceof PaymentInitiation || $initiation->receipt !== null => $response,
            $initiation->redirectUrl !== null => redirect()->away($initiation->redirectUrl),
            default => back()->with('shop_ok', __('forum_commerce.payment_pending')),
        };
    }

    public static function run(string $action, Closure $run, string $success): RedirectResponse
    {
        $key = 'shop-forum:'.$action.':'.(ShopMember::id() ?? request()->ip());
        if (RateLimiter::tooManyAttempts($key, self::PER_MINUTE)) {
            return back()->with('shop_error', __('forum_commerce.error_too_many'));
        }
        RateLimiter::hit($key, 60);

        try {
            $run();
        } catch (ValidationException $e) {
            return FrontFeedback::fromException(back()->withInput(), $e);
        }

        return back()->with('shop_ok', $success);
    }
}
