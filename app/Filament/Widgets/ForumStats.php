<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Forum\Profiles\ForumProfileResource;
use App\Filament\Resources\Forum\Reports\ForumReportResource;
use App\Filament\Resources\Forum\Threads\ForumThreadResource;
use App\Filament\Support\ForumAdmin;
use App\Models\Forum\ForumPost;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumReport;
use App\Models\Forum\ForumThread;
use App\Support\AppModules;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ForumStats extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected function getHeading(): ?string
    {
        return (string) __('admin.group.forum');
    }

    public static function canView(): bool
    {
        return AppModules::hasForum() && ForumThreadResource::canViewAny();
    }

    protected function getStats(): array
    {
        return [
            Stat::make(__('admin.nav.forum_threads'), (string) ForumThread::query()->published()->count())->url(ForumThreadResource::getUrl('index')),
            Stat::make(ForumAdmin::label('pending_review'), (string) ForumPost::query()->where('status', ForumThread::PENDING)->count())->color('warning')->url(ForumThreadResource::getUrl('index')),
            Stat::make(__('admin.nav.forum_reports'), (string) ForumReport::query()->where('status', ForumReport::PENDING)->count())->color('danger')->url(ForumReportResource::getUrl('index')),
            Stat::make(ForumAdmin::label('members'), (string) ForumProfile::query()->count())->url(ForumProfileResource::getUrl('index')),
        ];
    }
}
