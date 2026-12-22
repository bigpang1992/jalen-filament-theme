<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Shop\Customer;
use App\Models\Shop\Order;
use App\Models\Shop\Product;
use App\Models\Shop\ShopAfterSale;
use App\Models\Shop\ShopCoupon;
use App\Support\ShopCouponBook;
use App\Support\ShopMember;
use App\Support\ShopPasswordReset;
use App\Support\ShopRecent;
use App\Support\ShopWallet;
use App\Support\TableExists;
use App\Models\Shop\ShopCustomerGroup;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ShopAccountController extends Controller
{
    public function loginForm(): View
    {
        return view('front.shop.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::guard('shop')->attempt(['email' => $data['email'], 'password' => $data['password']], true)) {
            return back()->withInput()->with('shop_error', __('front.shop.login_failed'));
        }

        $request->session()->regenerate();

        return redirect()->intended(route('front.shop.account'));
    }

    public function registerForm(): View
    {
        return view('front.shop.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:120'],
            'phone' => ['required', 'string', 'max:40'],
            'password' => ['required', 'string', 'min:6', 'max:80'],
            'invite_code' => ['nullable', 'string', 'max:16'],
        ]);

        $customer = Customer::query()->where('email', $data['email'])->first();
        if ($customer && $customer->isMember()) {
            return back()->withInput()->with('shop_error', __('front.shop.email_taken'));
        }

        $parentId = null;
        if (! empty($data['invite_code'])) {
            $parentId = Customer::query()->where('invite_code', strtoupper($data['invite_code']))->value('id');
        }

        if ($customer) {
            $customer->fill([
                'name' => $data['name'],
                'phone' => $data['phone'],
                'password' => $data['password'],
                'parent_id' => $parentId,
            ])->save();
        } else {
            $customer = Customer::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => $data['password'],
                'parent_id' => $parentId,
            ]);
        }

        if (TableExists::has('shop_customer_groups') && empty($customer->customer_group_id)) {
            $groupId = ShopCustomerGroup::query()->where('is_default', true)->where('is_active', true)->value('id');
            if ($groupId) {
                $customer->forceFill(['customer_group_id' => $groupId])->save();
            }
        }

        Auth::guard('shop')->login($customer, true);
        $request->session()->regenerate();
        $gifted = ShopCouponBook::giftOnRegister($customer);
        $ok = $gifted > 0 ? __('front.shop.register_ok_gift') : __('front.shop.register_ok');

        return redirect()->route('front.shop.account')->with('shop_ok', $ok);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('shop')->logout();
        $request->session()->regenerateToken();

        return redirect()->route('front.home');
    }

    public function account(): View
    {
        $member = ShopMember::user();

        return view('front.shop.account', [
            'member' => $member,
            'orders' => $member->orders()->latest()->limit(5)->get(),
        ]);
    }

    public function addresses(): View
    {
        return view('front.shop.addresses', [
            'addresses' => ShopMember::user()->shopAddresses()->orderByDesc('is_default')->get(),
        ]);
    }

    public function saveAddress(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'phone' => ['required', 'string', 'max:40'],
            'city' => ['required', 'string', 'max:80'],
            'street' => ['required', 'string', 'max:160'],
            'is_default' => ['nullable', 'boolean'],
        ]);
        $member = ShopMember::user();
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
        return view('front.shop.favorites', [
            'favorites' => ShopMember::user()->favorites()->with('product')->latest()->get(),
        ]);
    }

    public function points(): View
    {
        $member = ShopMember::user();

        return view('front.shop.points', [
            'member' => $member,
            'logs' => $member->pointLogs()->latest()->paginate(20),
        ]);
    }

    public function coupons(): View
    {
        $member = ShopMember::user();

        return view('front.shop.coupons', [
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
        return view('front.shop.forgot');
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
            return back()->withInput()->with('shop_error', __('front.shop.reset_mismatch'));
        }

        $customer->forceFill(['password' => $data['password']])->save();

        return redirect()->route('front.shop.login')->with('shop_ok', __('front.shop.reset_ok'));
    }

    public function resetForm(string $locale, string $token): View
    {
        return view('front.shop.reset', [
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

        return redirect()->route('front.shop.login')->with('shop_ok', __('front.shop.reset_ok'));
    }

    public function profile(): View
    {
        return view('front.shop.profile', [
            'member' => ShopMember::user(),
        ]);
    }

    public function saveProfile(Request $request): RedirectResponse
    {
        $member = ShopMember::user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'phone' => ['required', 'string', 'max:40'],
        ]);
        $member->forceFill($data)->save();

        return back()->with('shop_ok', __('front.shop.profile_saved'));
    }

    public function savePassword(Request $request): RedirectResponse
    {
        $member = ShopMember::user();
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:6', 'max:80', 'confirmed'],
        ]);
        if (! Hash::check($data['current_password'], (string) $member->password)) {
            return back()->with('shop_error', __('front.shop.password_wrong'));
        }
        $member->forceFill(['password' => $data['password']])->save();

        return back()->with('shop_ok', __('front.shop.password_saved'));
    }

    public function updateAddress(Request $request, string $locale, int $id): RedirectResponse
    {
        $address = ShopMember::user()->shopAddresses()->whereKey($id)->firstOrFail();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'phone' => ['required', 'string', 'max:40'],
            'city' => ['required', 'string', 'max:80'],
            'street' => ['required', 'string', 'max:160'],
            'is_default' => ['nullable', 'boolean'],
        ]);
        if (! empty($data['is_default'])) {
            ShopMember::user()->shopAddresses()->update(['is_default' => false]);
        }
        $address->fill($data + ['is_default' => (bool) ($data['is_default'] ?? false)])->save();

        return back()->with('shop_ok', __('front.shop.address_saved'));
    }

    public function afterSales(): View
    {
        return view('front.shop.after-sales', [
            'sales' => ShopAfterSale::query()->with('order')->where('customer_id', ShopMember::id())->latest()->paginate(10),
        ]);
    }

    public function history(): View
    {
        return view('front.shop.history', [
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

        return view('front.shop.reviews', [
            'pending' => $pending,
            'done' => $done,
        ]);
    }

    public function wallet(): View
    {
        $member = ShopMember::user();

        return view('front.shop.wallet', [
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
}
