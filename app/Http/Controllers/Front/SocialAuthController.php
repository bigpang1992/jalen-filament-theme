<?php

declare(strict_types=1);

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Support\Shop\SocialAuthService;
use App\Support\ShopMember;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;
use Throwable;

final class SocialAuthController extends Controller
{
    public function redirect(string $locale, string $provider): SymfonyRedirectResponse
    {
        $meta = SocialAuthService::findProvider($provider);
        abort_if($meta === null, 404);

        return SocialAuthService::makeDriver($meta['key'])->redirect();
    }

    public function callback(Request $request, string $locale, string $provider): RedirectResponse
    {
        $meta = SocialAuthService::findProvider($provider);
        abort_if($meta === null, 404);

        $actingMember = ShopMember::user();
        $fallbackRoute = $actingMember ? 'front.shop.profile' : 'front.shop.login';

        try {
            $socialUser = SocialAuthService::resolveUser($meta['key']);
            $result = SocialAuthService::handleCallback($meta['key'], $socialUser, $actingMember);
        } catch (\App\Exceptions\SocialAuthException $e) {
            return redirect()->route($fallbackRoute)->with('shop_error', $e->userMessage());
        } catch (RuntimeException $e) {
            return redirect()->route($fallbackRoute)->with('shop_error', $this->errorMessage($e->getMessage()));
        } catch (Throwable $e) {
            Log::warning('shop.social.callback_failed', [
                'provider' => $meta['key'],
                'error' => $e::class,
            ]);

            return redirect()->route($fallbackRoute)->with('shop_error', __('front.shop.social_error_failed'));
        }

        if ($actingMember) {
            return redirect()->route('front.shop.profile')
                ->with('shop_ok', __('front.shop.social_linked', ['provider' => $meta['label']]));
        }

        Auth::guard('shop')->login($result['customer'], true);
        $request->session()->regenerate();

        $notice = $result['created']
            ? ($result['gifted'] > 0 ? __('front.shop.register_ok_gift') : __('front.shop.register_ok'))
            : __('front.shop.social_login_ok', ['provider' => $meta['label']]);

        return redirect()->intended(route('front.shop.account'))->with('shop_ok', $notice);
    }

    public function unlink(string $locale, string $provider): RedirectResponse
    {
        $member = ShopMember::user();
        abort_if($member === null, 401);

        $providerKey = strtolower(trim($provider));
        if (! SocialAuthService::unlink($member, $providerKey)) {
            return back()->with('shop_error', __('front.shop.social_unlink_blocked'));
        }

        $label = (string) (config('social-auth.providers.'.$providerKey.'.label') ?? ucfirst($providerKey));

        return back()->with('shop_ok', __('front.shop.social_unlinked', ['provider' => $label]));
    }

    private function errorMessage(string $code): string
    {
        return match ($code) {
            'social_already_linked' => (string) __('front.shop.social_error_already_linked'),
            'social_account_deleted' => (string) __('front.shop.social_error_account_deleted'),
            'social_email_required' => (string) __('front.shop.social_error_email_required'),
            'social_email_unverified' => (string) __('front.shop.social_error_email_unverified'),
            'social_registration_disabled' => (string) __('front.shop.social_error_register_disabled'),
            default => (string) __('front.shop.social_error_failed'),
        };
    }
}
