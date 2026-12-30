<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Shop\PaymentIntentStatus;
use App\Support\Shop\Payment\PaymentException;
use App\Support\Shop\Payment\PaymentRegistry;
use App\Support\Shop\Payment\PaymentSettlement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaymentCallbackController extends Controller
{
    public function __invoke(Request $request, string $channel): JsonResponse
    {
        $gateway = PaymentRegistry::find($channel) ?? abort(404);

        try {
            $intent = PaymentSettlement::settle($gateway, $gateway->verifyCallback($request));
        } catch (PaymentException $e) {
            if ($e->ignored) {
                return response()->json(['ok' => true, 'ignored' => true, 'reason' => $e->reason]);
            }
            Log::warning('shop.payment.callback_rejected', ['channel' => $channel, 'reason' => $e->reason]);

            return response()->json(['ok' => false, 'error' => $e->reason], $e->status);
        }

        return response()->json([
            'ok' => true,
            'status' => $intent->status instanceof PaymentIntentStatus ? $intent->status->value : (string) $intent->status,
        ]);
    }
}
