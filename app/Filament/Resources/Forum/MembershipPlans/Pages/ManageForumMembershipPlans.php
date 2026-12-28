<?php

namespace App\Filament\Resources\Forum\MembershipPlans\Pages;

use App\Filament\Resources\Forum\MembershipPlans\ForumMembershipPlanResource;
use App\Filament\Support\ManageForumRecords;

class ManageForumMembershipPlans extends ManageForumRecords
{
    protected static string $resource = ForumMembershipPlanResource::class;
}
