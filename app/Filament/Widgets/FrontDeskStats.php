<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Cms\Inquiries\InquiryResource;
use App\Filament\Resources\Landing\Leads\LeadResource;
use App\Models\Cms\CmsInquiry;
use App\Models\Landing\LandingLead;
use App\Support\AppModules;
use App\Support\SiteKind;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Schema;
use Jalen\FilamentTheme\Foundation\FoundationConfig;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;

class FrontDeskStats extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected function getHeading(): ?string
    {
        return __('admin.desk.inbox');
    }

    public static function canView(): bool
    {
        $user = FoundationConfig::authUser() ?? auth('admin')->user();
        if (! $user instanceof AdminUser) {
            return false;
        }
        if (! SiteKind::is(SiteKind::OFFICIAL) && ! SiteKind::is(SiteKind::LANDING)) {
            return false;
        }

        return (AppModules::enabled('cms') && $user->hasPermission('cms_inquiries.view'))
            || (AppModules::enabled('landing') && $user->hasPermission('landing_leads.view'));
    }

    protected function getStats(): array
    {
        $user = FoundationConfig::authUser() ?? auth('admin')->user();
        if (! $user instanceof AdminUser) {
            return [];
        }

        $stats = [];
        if (AppModules::enabled('cms') && $user->hasPermission('cms_inquiries.view') && Schema::hasTable('cms_inquiries')) {
            $count = CmsInquiry::query()->where('status', 'new')->count();
            $stats[] = Stat::make(__('admin.cms.inquiry_new_count'), (string) $count)
                ->url(InquiryResource::getUrl('index'));
        }
        if (AppModules::enabled('landing') && $user->hasPermission('landing_leads.view') && Schema::hasTable('landing_leads')) {
            $count = LandingLead::query()->where('status', 'new')->count();
            $stats[] = Stat::make(__('admin.landing.lead_new_count'), (string) $count)
                ->url(LeadResource::getUrl('index'));
        }

        return $stats;
    }
}
