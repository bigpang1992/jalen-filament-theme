<?php

namespace Tests;

use Filament\Facades\Filament;
use Jalen\FilamentTheme\Foundation\Models\AdminRole;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;

abstract class ForumAdminTestCase extends ForumTestCase
{
    protected function setUp(): void
    {
        putenv('JALEN_SITE_KIND=forum_shop');
        $_ENV['JALEN_SITE_KIND'] = 'forum_shop';
        $_SERVER['JALEN_SITE_KIND'] = 'forum_shop';

        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $user = AdminUser::query()->create(['username' => 'forum_admin', 'password' => 'password', 'name' => 'Forum Admin']);
        $user->roles()->attach(AdminRole::query()->firstOrCreate(['slug' => 'administrator'], ['name' => 'Administrator']));
        $this->actingAs($user, 'admin');
    }

    protected function adminUrl(string $path): string
    {
        return '/'.config('jalen-foundation.admin_path', 'j7p3w8').'/'.ltrim($path, '/');
    }
}
