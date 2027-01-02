<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Shop\Customer;
use App\Models\Shop\Order;
use App\Models\Shop\Product;
use App\Models\Shop\ShopAfterSale;
use App\Models\Shop\ShopCoupon;
use App\Support\AiCs\AiCsSessions;
use App\Support\AppModules;
use App\Support\Distribution\UsRegionNormalizer;
use App\Support\Feedback\FrontFeedback;
use App\Support\Forum\ForumProfiles;
use App\Support\Forum\ForumRegistration;
use App\Support\Mobile\FrontView;
use App\Support\Shop\CustomerEmailVerification;
use App\Support\Shop\ShopForumAccount;
use App\Support\Shop\ShopRegistration;
use App\Support\Shop\SocialAuthService;
use App\Support\ShopCouponBook;
use App\Support\ShopMember;
use App\Support\ShopPasswordReset;
use App\Support\ShopRecent;
use App\Support\ShopWallet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ShopAccountController extends Controller
{
    public function loginForm(): View
    {
        return FrontView::page('front.shop.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::guard('shop')->attempt(['email' => $data['email'], 'password' => $data['password']], true)) {
            return FrontFeedback::onField(back()->withInput()->with('shop_error', __('front.shop.login_failed')), 'password');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('front.shop.account'));
    }

    public function registerForm(): View
    {
        return FrontView::page('front.shop.register');
    }

    public function register(Request $request): RedirectResponse
    {
        if (AppModules::hasForum()) {
            $customer = ForumRegistration::register($request);
            if (! $customer) {
                return back()->with('shop_ok', __('front.forum.guest_claim_sent'));
            }

            return $this->finishRegistration($request, $customer);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:120'],
            'phone' => ['required', 'string', 'max:40'],
            'password' => ['required', 'string', 'min:6', 'max:80'],
            'invite_code' => ['nullable', 'string', 'max:16'],
        ]);

        $existing = ShopRegistration::find($data['email']);
        if ($existing && ! $existing->isMember()) {
            ShopRegistration::requestGuestClaim($existing);

            return back()->with('shop_ok', __('front.forum.guest_claim_sent'));
        }
        $customer = $existing ? null : ShopRegistration::tryCreate($data);
        if (! $customer) {
            return FrontFeedback::onField(back()->withInput()->with('shop_error', __('front.shop.email_taken')), 'email');
        }

        return $this->finishRegistration($request, $customer);
    }

    private function finishRegistration(Request $request, Customer $customer): RedirectResponse
    {
        Auth::guard('shop')->login($customer, true);
        $request->session()->regenerate();
        CustomerEmailVerification::send($customer);
        $gifted = ShopCouponBook::giftOnRegister($customer);
        $ok = $gifted > 0 ? __('front.shop.register_ok_gift') : __('front.shop.register_ok');

        return redirect()->route('front.shop.account')->with('shop_ok', $ok);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('shop')->logout();
        $request->session()->forget('shop_last_order');
        if (AppModules::hasForum()) {
            ShopForumAccount::forgetSession();
        }
        AiCsSessions::forgetVisitor($request);
        $request->session()->regenerateToken();

        return redirect()->route('front.home');
    }

    public function account(): View
    {
        $member = ShopMember::user();

        return FrontView::page('front.shop.account', [
            'member' => $member,
            'orders' => $member->orders()->latest()->limit(5)->get(),
        ]);
    }

    public function addresses(): View
    {
        return FrontView::page('front.shop.addresses', [
            'addresses' => ShopMember::user()->shopAddresses()->orderByDesc('is_default')->get(),
        ]);
    }

    public function saveAddress(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'phone' => ['required', 'string', 'max:40'],
            'country' => ['nullable', 'string', 'max:8'],
            'state' => ['nullable', 'string', 'max:32'],
            'county' => ['nullable', 'string', 'max:80'],
            'city' => ['required', 'string', 'max:80'],
            'zip' => ['nullable', 'string', 'max:20'],
            'street' => ['required', 'string', 'max:160'],
            'is_default' => ['nullable', 'boolean'],
        ]);
        $data = self::normalizeUsAddress($data);
        $member = ShopMember::user();
        if (AppModules::hasForum()) {
            return ShopForumAccount::addAddress($member, $data)
                ? back()->with('shop_ok', __('front.shop.address_saved'))
                : back()->withInput()->with('shop_error', __('forum_commerce.error_address_limit', ['max' => ShopForumAccount::MAX_ADDRESSES]));
        }
        if (! empty($data['is_default'])) {
            $member->shopAddresses()->update(['is_default' => false]);
        }
        $member->shopAddresses()->create($data + ['is_default' => (bool) ($data['is_default'] ?? false)]);

        return back()->with('shop_ok', __('front.shop.address_saved'));
    }

    public function deleteAddress(string $locale, int $id): RedirectResponse
    {
        ShopMember::user()->shopAddresses()->whereKey($id)->delete();

        return back()->with('shop_ok', __('front.shop.address_deleted'));
    }

    public function favorites(): View
    {
        return FrontView::page('front.shop.favorites', [
            'favorites' => ShopMember::user()->favorites()->with('product')->latest()->get(),
        ]);
    }

    public function points(): View
    {
        $member = ShopMember::user();

        return FrontView::page('front.shop.points', [
            'member' => $member,
            'logs' => $member->pointLogs()->latest()->paginate(20),
        ]);
    }

    public function coupons(): View
    {
        $member = ShopMember::user();

        return FrontView::page('front.shop.coupons', [
            'coupons' => ShopCoupon::query()->where('is_active', true)->latest()->get(),
            'owned' => $member->id,
        ]);
    }

    public function claimCoupon(Request $request): RedirectResponse
    {
        $coupon = ShopCoupon::query()->where('code', strtoupper(trim((string) $request->input('code'))))->first();
        if (! $coupon || ! ShopCouponBook::claim(ShopMember::user(), $coupon)) {
            return back()->with('shop_error', __('front.shop.coupon_fail'));
        }

        return back()->with('shop_ok', __('front.shop.coupon_ok'));
    }

    public function forgotForm(): View
    {
        return FrontView::page('front.shop.forgot');
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        if (! ShopPasswordReset::usesDemoForm()) {
            $data = $request->validate([
                'email' => ['required', 'email'],
            ]);
            ShopPasswordReset::sendLink($data['email']);

            return back()->with('shop_ok', __('front.shop.reset_sent'));
        }

        $data = $request->validate([
            'email' => ['required', 'email'],
            'phone' => ['required', 'string', 'max:40'],
            'password' => ['required', 'string', 'min:6', 'max:80', 'confirmed'],
        ]);

        $customer = Customer::query()
            ->where('email', $data['email'])
            ->where('phone', $data['phone'])
            ->first();
        if (! $customer || ! $customer->isMember()) {
            return FrontFeedback::onField(back()->withInput()->with('shop_error', __('front.shop.reset_mismatch')), 'email');
        }

        $customer->forceFill(['password' => $data['password']])->save();
        SocialAuthService::markPasswordSet($customer);

        return redirect()->route('front.shop.login')->with('shop_ok', __('front.shop.reset_ok'));
    }

    public function resetForm(string $locale, string $token): View
    {
        return FrontView::page('front.shop.reset', [
            'token' => $token,
            'email' => (string) request()->query('email', ''),
        ]);
    }

    public function resetWithToken(Request $request, string $locale, string $token): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:6', 'max:80', 'confirmed'],
        ]);

        if (! ShopPasswordReset::consume($data['email'], $token, $data['password'])) {
            return back()->withInput()->with('shop_error', __('front.shop.reset_invalid'));
        }
        $resetCustomer = Customer::query()->where('email', $data['email'])->first();
        if ($resetCustomer instanceof Customer) {
            SocialAuthService::markPasswordSet($resetCustomer);
        }

        return redirect()->route('front.shop.login')->with('shop_ok', __('front.shop.reset_ok'));
    }

    public function profile(): View
    {
        $member = ShopMember::user();
        $socialAccounts = $member->socialAccounts()->get()->keyBy('provider');

        return FrontView::page('front.shop.profile', [
            'member' => $member,
            'socialAccounts' => $socialAccounts,
            'socialProviders' => SocialAuthService::enabledProviders(),
            'socialOnly' => SocialAuthService::isSocialOnly($member),
        ]);
    }

    public function saveProfile(Request $request): RedirectResponse
    {
        $member = ShopMember::user();
        $forum = AppModules::hasForum();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'phone' => [$forum ? 'nullable' : 'required', 'string', 'max:40'],
            'signature' => ['nullable', 'string', 'max:120'],
        ]);
        if ($forum) {
            $forumProfile = ForumProfiles::for($member);
            if ((string) ($data['signature'] ?? '') !== (string) $forumProfile->signature) {
                ForumProfiles::updateSignature($forumProfile, $data['signature'] ?? null);
            }
        }
        unset($data['signature']);
        $member->forceFill($data)->save();

        return back()->with('shop_ok', __('front.shop.profile_saved'));
    }

    public function savePassword(Request $request): RedirectResponse
    {
        $member = ShopMember::user();
        $socialOnly = SocialAuthService::isSocialOnly($member);
        $rules = [
            'password' => ['required', 'string', 'min:6', 'max:80', 'confirmed'],
        ];
        if (! $socialOnly) {
            $rules['current_password'] = ['required', 'string'];
        }

        $data = $request->validate($rules);
        if (! $socialOnly && ! Hash::check((string) ($data['current_password'] ?? ''), (string) $member->password)) {
            return FrontFeedback::onField(back()->with('shop_error', __('front.shop.password_wrong')), 'current_password');
        }
        $member->forceFill(['password' => $data['password']])->save();
        SocialAuthService::markPasswordSet($member);

        return back()->with('shop_ok', __('front.shop.password_saved'));
    }

    public function updateAddress(Request $request, string $locale, int $id): RedirectResponse
    {
        $address = ShopMember::user()->shopAddresses()->whereKey($id)->firstOrFail();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'phone' => ['required', 'string', 'max:40'],
            'country' => ['nullable', 'string', 'max:8'],
            'state' => ['nullable', 'string', 'max:32'],
            'county' => ['nullable', 'string', 'max:80'],
            'city' => ['required', 'string', 'max:80'],
            'zip' => ['nullable', 'string', 'max:20'],
            'street' => ['required', 'string', 'max:160'],
            'is_default' => ['nullable', 'boolean'],
        ]);
        $data = self::normalizeUsAddress($data);
        if (! empty($data['is_default'])) {
            ShopMember::user()->shopAddresses()->update(['is_default' => false]);
        }
        $address->fill($data + ['is_default' => (bool) ($data['is_default'] ?? false)])->save();

        return back()->with('shop_ok', __('front.shop.address_saved'));
    }

    public function afterSales(): View
    {
        return FrontView::page('front.shop.after-sales', [
            'sales' => ShopAfterSale::query()->with('order')->where('customer_id', ShopMember::id())->latest()->paginate(10),
        ]);
    }

    public function history(): View
    {
        return FrontView::page('front.shop.history', [
            'products' => ShopRecent::products(),
        ]);
    }

    public function reviews(): View
    {
        $memberId = ShopMember::id();
        $done = Comment::query()
            ->where('customer_id', $memberId)
            ->where('commentable_type', Product::class)
            ->latest()
            ->get();
        $reviewed = $done->map(fn (Comment $comment): string => $comment->order_id.'-'.$comment->commentable_id);
        $pending = Order::query()
            ->with('orderItems')
            ->where('customer_id', $memberId)
            ->where('status', 'delivered')
            ->latest()
            ->get()
            ->flatMap(function (Order $order) use ($reviewed) {
                return $order->orderItems
                    ->filter(fn ($item): bool => ! $reviewed->contains($order->id.'-'.$item->product_id))
                    ->map(fn ($item): array => ['order' => $order, 'item' => $item]);
            });

        return FrontView::page('front.shop.reviews', [
            'pending' => $pending,
            'done' => $done,
        ]);
    }

    public function wallet(): View
    {
        $member = ShopMember::user();

        return FrontView::page('front.shop.wallet', [
            'member' => $member,
            'logs' => $member->walletLogs()->latest()->paginate(20),
            'canRecharge' => ShopWallet::allowsSelfRecharge(),
        ]);
    }

    public function rechargeWallet(Request $request): RedirectResponse
    {
        abort_unless(ShopWallet::allowsSelfRecharge(), 403);

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:1', 'max:5000'],
        ]);
        ShopWallet::add(ShopMember::user(), (float) $data['amount'], 'recharge');

        return back()->with('shop_ok', __('front.shop.wallet_recharged'));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function normalizeUsAddress(array $data): array
    {
        if (array_key_exists('country', $data) && filled($data['country'])) {
            $data['country'] = UsRegionNormalizer::normalizeCountry((string) $data['country']);
        }
        if (array_key_exists('state', $data) && filled($data['state'])) {
            $data['state'] = UsRegionNormalizer::normalizeState((string) $data['state']) ?? (string) $data['state'];
        }
        if (array_key_exists('zip', $data) && filled($data['zip'])) {
            $data['zip'] = UsRegionNormalizer::normalizeZip((string) $data['zip']) ?? (string) $data['zip'];
        }

        return $data;
    }
}
