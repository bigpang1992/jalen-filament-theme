<?php

declare(strict_types=1);

namespace App\Http\Controllers\Front\Forum\Social;

use App\Enums\Forum\ForumNoticeType;
use App\Enums\Forum\ForumPmPolicy;
use App\Http\Controllers\Front\Forum\ForumController;
use App\Support\Forum\Social\ForumMessagePolicy;
use App\Support\Forum\Social\ForumSocialPreferences;
use App\Support\Mobile\FrontView;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ForumSocialSettingsController extends ForumController
{
    public function edit(): View
    {
        $profile = $this->profile();

        return FrontView::page('front.forum.social.settings', [
            'types' => ForumNoticeType::optional(),
            'muted' => ForumSocialPreferences::muted($profile),
            'policies' => ForumPmPolicy::values(),
            'policy' => ForumPmPolicy::fromStored($profile->pm_policy)->value,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $optional = ForumNoticeType::optional();
        $profile = $this->profile();
        $policyRule = ForumMessagePolicy::enabled() ? 'required' : 'nullable';
        $data = $request->validate([
            'muted' => ['nullable', 'array', 'max:'.count($optional)],
            'muted.*' => ['string', Rule::in($optional)],
            'pm_policy' => [$policyRule, 'string', Rule::in(ForumPmPolicy::values())],
        ]);
        $policy = $data['pm_policy'] ?? ForumPmPolicy::fromStored($profile->pm_policy)->value;
        ForumSocialPreferences::save($profile, $data['muted'] ?? [], $policy);

        return redirect()->route('front.forum.my.settings')->with('forum_ok', __('forum_social.settings_saved'));
    }
}
