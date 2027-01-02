<?php

declare(strict_types=1);

namespace App\Support\Shop;

use App\Models\Shop\Customer;
use App\Support\AppModules;
use App\Support\Feedback\FrontFeedback;
use App\Support\Shop\Payment\ShopPayments;
use App\Support\ShopCart;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists as ExistsRule;

/** 结算表单校验与收货信息回填。 */
final class ShopCheckoutInput
{
    /** @return array<string, mixed> */
    public static function validate(Request $request, ?Customer $member): array
    {
        $digital = AppModules::hasForum() && ShopDigital::cartMode(ShopCart::lines(true)) === ShopDigital::DELIVERY;
        $pickup = ! $digital && $request->input('delivery_type') === 'pickup';
        $contact = $digital ? 'nullable' : ($pickup ? 'required' : 'required_without:address_id');
        $address = $digital || $pickup ? 'nullable' : 'required_without:address_id';

        $data = $request->validate([
            'idempotency_key' => ['nullable', 'string', 'max:80'],
            'name' => [$contact, 'nullable', 'string', 'max:80'],
            'phone' => [$contact, 'nullable', 'string', 'max:40'],
            'email' => [$member || $digital ? 'nullable' : 'required', 'nullable', 'email', 'max:120'],
            'city' => [$address, 'nullable', 'string', 'max:80'],
            'state' => ['nullable', 'string', 'max:32'],
            'county' => ['nullable', 'string', 'max:80'],
            'zip' => ['nullable', 'string', 'max:20'],
            'country' => ['nullable', 'string', 'max:8'],
            'street' => [$address, 'nullable', 'string', 'max:160'],
            'forum_credits' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:400'],
            'coupon_code' => ['nullable', 'string', 'max:40'],
            'points' => ['nullable', 'integer', 'min:0'],
            'payment_method' => ['nullable', Rule::in(ShopPayments::checkoutMethods())],
            'invoice_type' => ['nullable', 'in:none,personal,company'],
            'invoice_title' => ['required_if:invoice_type,personal,company', 'nullable', 'string', 'max:120'],
            'invoice_tax_no' => ['required_if:invoice_type,company', 'nullable', 'string', 'max:40'],
            'address_id' => $digital || $pickup ? ['nullable', 'integer'] : ['nullable', 'integer', self::ownedAddress($member)],
            'delivery_type' => ['nullable', 'in:express,pickup'],
            'pickup_store_id' => [$pickup ? 'required' : 'nullable', 'integer'],
        ], ['address_id.exists' => __('front_feedback.custom.address_missing')]);

        return $member ? self::fillMember($data, $member) : $data;
    }

    public static function rememberOffers(Request $request): void
    {
        // 下单失败回跳时地址栏仍带着旧参数，不能把已剔除的优惠券再套用一次。
        if (FrontFeedback::submittedForm() !== null) {
            return;
        }
        if ($request->filled('forum_credits') && ShopForumCheckout::isRedeemEnabled()) {
            session([ShopForumCheckout::SESSION_KEY => max(0, (int) $request->query('forum_credits'))]);
        }
        if ($request->has('coupon_code')) {
            $coupon = strtoupper(trim((string) $request->query('coupon_code')));
            $coupon === '' ? session()->forget('shop_coupon') : session(['shop_coupon' => $coupon]);
        }
        if ($request->filled('points')) {
            session(['shop_points' => (int) $request->query('points')]);
        }
        if ($request->filled('delivery_type')) {
            session(['shop_delivery' => $request->query('delivery_type') === 'pickup' ? 'pickup' : 'express']);
        }
    }

    /** @param  array<string, mixed>  $quote */
    public static function dropRejectedCoupon(array $quote): ?string
    {
        $code = (string) session('shop_coupon', '');
        if ($code === '' || ($quote['coupon_code'] ?? '') !== '') {
            return null;
        }
        session()->forget('shop_coupon');
        $fields = (array) session(FrontFeedback::FIELD_KEY, []);
        $fields['coupon_code'] ??= (string) __('front_feedback.custom.coupon_unusable');
        session()->now(FrontFeedback::FIELD_KEY, $fields);

        return $code;
    }

    private static function ownedAddress(?Customer $member): ExistsRule
    {
        $relation = ($member ?? new Customer)->shopAddresses();

        return Rule::exists($relation->getRelated()->getTable(), $relation->getRelated()->getKeyName())
            ->where($relation->getForeignKeyName(), (int) $member?->id);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function fillMember(array $data, Customer $member): array
    {
        $address = empty($data['address_id']) ? null : $member->shopAddresses()->whereKey($data['address_id'])->first();
        if ($address) {
            $data['name'] = $address->name;
            $data['phone'] = $address->phone;
            $data['country'] = $address->country ?? 'us';
            $data['state'] = $address->state;
            $data['county'] = $address->county;
            $data['city'] = $address->city;
            $data['zip'] = $address->zip;
            $data['street'] = $address->street;
        }
        $data['email'] = $member->email;
        $data['name'] = ($data['name'] ?? null) ?: $member->name;
        $data['phone'] = ($data['phone'] ?? null) ?: $member->phone;

        return $data;
    }
}
