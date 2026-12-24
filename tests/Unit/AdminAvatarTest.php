<?php

namespace Tests\Unit;

use Illuminate\Support\Facades\Storage;
use Jalen\FilamentTheme\AvatarProviders\InitialsAvatarProvider;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Tests\TestCase;

class AdminAvatarTest extends TestCase
{
    public function test_missing_avatar_file_returns_null_instead_of_broken_url(): void
    {
        Storage::fake('public');

        $user = new AdminUser([
            'username' => 'admin',
            'name' => 'Administrator',
            'avatar' => 'avatars/admin/missing.jpg',
        ]);

        $this->assertNull($user->getFilamentAvatarUrl());
    }

    public function test_existing_public_disk_avatar_keeps_storage_url(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('avatars/admin/real.jpg', 'fake-image');

        $user = new AdminUser([
            'username' => 'admin',
            'name' => 'Administrator',
            'avatar' => 'avatars/admin/real.jpg',
        ]);

        $url = $user->getFilamentAvatarUrl();

        $this->assertNotNull($url);
        $this->assertStringContainsString('avatars/admin/real.jpg', $url);
    }

    public function test_blank_avatar_returns_null(): void
    {
        $user = new AdminUser([
            'username' => 'admin',
            'name' => 'Administrator',
            'avatar' => null,
        ]);

        $this->assertNull($user->getFilamentAvatarUrl());
    }

    public function test_default_avatar_is_local_svg_data_uri(): void
    {
        $user = new AdminUser([
            'username' => 'admin',
            'name' => 'Administrator',
        ]);

        $url = app(InitialsAvatarProvider::class)->get($user);

        $this->assertStringStartsWith('data:image/svg+xml', $url);
        $this->assertStringContainsString(rawurlencode('A'), $url);
    }
}
