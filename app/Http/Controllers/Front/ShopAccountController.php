<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Shop\Customer;
use App\Models\Shop\ShopCoupon;
use App\Support\ShopCouponBook;
use App\Support\ShopMember;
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

        Auth::guard('shop')->login($customer, true);
        $request->session()->regenerate();

        return redirect()->route('front.shop.account')->with('shop_ok', __('front.shop.register_ok'));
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
}
