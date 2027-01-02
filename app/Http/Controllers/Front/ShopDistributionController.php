<?php

declare(strict_types=1);

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Distribution\DistApplication;
use App\Models\Distribution\DistOrderCommission;
use App\Models\Distribution\DistRegion;
use App\Models\Distribution\DistRegionAgent;
use App\Models\Distribution\DistTaxProfile;
use App\Models\Distribution\DistWithdrawal;
use App\Support\Distribution\DistributionAgreementService;
use App\Support\Distribution\DistributionClickTracker;
use App\Support\Distribution\DistributionLedgerService;
use App\Support\Distribution\DistributionProgressService;
use App\Support\Distribution\DistributionSettings;
use App\Support\Distribution\DistributionTaxService;
use App\Support\Distribution\DistributionWithdrawalService;
use App\Support\Feedback\FrontFeedback;
use App\Support\Mobile\FrontView;
use App\Support\ShopMember;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class ShopDistributionController extends Controller
{
    public function index(): View
    {
        abort_unless(DistributionSettings::isEnabled(), 404);

        $member = ShopMember::user();
        $member->load(['agentLevel', 'customerGroup', 'distStat']);
        $account = DistributionLedgerService::accountFor((int) $member->id);
        $settings = DistributionSettings::current();
        $taxProfile = DistTaxProfile::query()->find($member->id);

        $inviteLink = route('front.shop.register', ['ref' => $member->invite_code]);

        return FrontView::page('front.shop.distribution', [
            'member' => $member,
            'account' => $account,
            'settings' => $settings,
            'taxProfile' => $taxProfile,
            'inviteLink' => $inviteLink,
            'commissions' => DistOrderCommission::query()
                ->with(['order', 'region'])
                ->where('beneficiary_id', $member->id)
                ->latest()
                ->limit(20)
                ->get(),
            'withdrawals' => DistWithdrawal::query()
                ->where('customer_id', $member->id)
                ->latest()
                ->limit(20)
                ->get(),
            'agreed' => DistributionAgreementService::hasAgreed($member),
            'agreementVersion' => DistributionAgreementService::CURRENT_VERSION,
            'progress' => DistributionProgressService::nextLevelProgress($member),
            'referrals' => DistributionProgressService::maskedDirectReferrals($member),
            'regions' => DistRegion::query()->where('level', 'state')->where('is_active', true)->orderBy('code')->get(['id', 'code', 'name']),
            'myRegions' => DistRegionAgent::query()->with('region')->where('customer_id', $member->id)->latest('id')->get(),
            'pendingApplications' => DistApplication::query()->where('customer_id', $member->id)->where('status', 'pending')->pluck('type')->all(),
            'funnel' => DistributionClickTracker::summaryFor((int) $member->id),
        ]);
    }

    public function withdraw(Request $request): RedirectResponse
    {
        abort_unless(DistributionSettings::isEnabled(), 404);

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01', 'max:100000'],
            'method' => ['required', 'in:bank,paypal,stripe_connect,wallet'],
            'payout_account' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $withdrawal = DistributionWithdrawalService::apply(
                ShopMember::user(),
                (float) $data['amount'],
                (string) $data['method'],
                isset($data['payout_account']) ? (string) $data['payout_account'] : null,
            );
        } catch (ValidationException $e) {
            return FrontFeedback::fromException(back()->withInput(), $e);
        }

        $key = $withdrawal->method === 'wallet'
            ? 'distribution.front.withdraw_wallet_ok'
            : 'distribution.front.withdraw_ok';

        return back()->with('shop_ok', __($key));
    }

    public function saveTax(Request $request): RedirectResponse
    {
        abort_unless(DistributionSettings::isEnabled(), 404);

        $data = $request->validate([
            'tax_form_type' => ['required', 'in:w9,w8ben'],
            'legal_name' => ['required', 'string', 'max:120'],
            'tax_id' => ['required', 'string', 'min:4', 'max:40'],
            'country' => ['nullable', 'string', 'max:8'],
            'address' => ['nullable', 'string', 'max:255'],
        ]);

        DistributionTaxService::saveProfile(ShopMember::user(), $data);

        return back()->with('shop_ok', __('distribution.front.tax_saved'));
    }

    public function agree(Request $request): RedirectResponse
    {
        abort_unless(DistributionSettings::isEnabled(), 404);
        $request->validate(['accept' => ['accepted']]);

        DistributionAgreementService::record(ShopMember::user(), $request->ip());

        return back()->with('shop_ok', __('distribution.front.agreement_ok'));
    }

    public function apply(Request $request): RedirectResponse
    {
        abort_unless(DistributionSettings::isEnabled(), 404);

        $member = ShopMember::user();
        $data = $request->validate([
            'type' => ['required', 'in:distributor,region_agent'],
            'region_id' => ['required_if:type,region_agent', 'nullable', 'integer', 'exists:dist_regions,id'],
            'social_channel' => ['nullable', 'string', 'max:160'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        if ($data['type'] === 'distributor' && $member->is_distributor) {
            return back()->with('shop_error', __('distribution.front.apply_already_distributor'));
        }

        $hasPending = DistApplication::query()
            ->where('customer_id', $member->id)
            ->where('type', (string) $data['type'])
            ->where('status', 'pending')
            ->exists();
        if ($hasPending) {
            return back()->with('shop_error', __('distribution.front.apply_duplicate'));
        }

        DistApplication::query()->create([
            'customer_id' => $member->id,
            'type' => (string) $data['type'],
            'region_id' => filled($data['region_id'] ?? null) ? (int) $data['region_id'] : null,
            'social_channel' => isset($data['social_channel']) ? (string) $data['social_channel'] : null,
            'note' => isset($data['note']) ? (string) $data['note'] : null,
            'status' => 'pending',
        ]);

        return back()->with('shop_ok', __('distribution.front.apply_ok'));
    }
}
