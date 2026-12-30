<?php

declare(strict_types=1);

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Shop\Customer;
use App\Support\Shop\CustomerEmailVerification;
use App\Support\ShopMember;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class CustomerEmailVerificationController extends Controller
{
    public function verify(Request $request, string $locale, int $id, string $hash): RedirectResponse
    {
        $customer = Customer::query()->find($id);
        $acting = ShopMember::user();

        if (! $customer instanceof Customer) {
            return redirect()->route($acting ? 'front.shop.account' : 'front.shop.login')
                ->with('shop_error', __('front.shop.email_verify_invalid'));
        }

        if ($acting instanceof Customer && (int) $acting->id !== (int) $customer->id) {
            return redirect()->route('front.shop.account')
                ->with('shop_error', __('front.shop.email_verify_invalid'));
        }

        if (! CustomerEmailVerification::verify($customer, $hash)) {
            return redirect()->route($acting ? 'front.shop.account' : 'front.shop.login')
                ->with('shop_error', __('front.shop.email_verify_invalid'));
        }

        return redirect()->route($acting ? 'front.shop.account' : 'front.shop.login')
            ->with('shop_ok', __('front.shop.email_verify_ok'));
    }

    public function resend(): RedirectResponse
    {
        $member = ShopMember::user();
        abort_if($member === null, 401);

        if ($member->hasVerifiedEmail()) {
            return back()->with('shop_ok', __('front.shop.email_verified'));
        }

        CustomerEmailVerification::send($member);

        return back()->with('shop_ok', __('front.shop.email_verify_sent'));
    }
}
