<?php

namespace Tests\Feature;

use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Jalen\FilamentTheme\Foundation\Models\AdminPermission;
use Jalen\FilamentTheme\Foundation\Models\AdminRole;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Jalen\FilamentTheme\Foundation\Resources\AdminUsers\AdminUserResource;
use Jalen\FilamentTheme\Foundation\Resources\AdminUsers\Pages\ListAdminUsers;
use Jalen\FilamentTheme\Foundation\Support\AdminPermissions;
use Livewire\Livewire;
use Tests\TestCase;

class AdminUserBulkDeleteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        AdminPermissions::sync();
    }

    public function test_bulk_delete_skips_super_admin_and_self(): void
    {
        $super = $this->superAdmin();
        $actor = $this->adminWith(['admins.view', 'admins.delete']);
        $other = AdminUser::query()->create([
            'username' => 'bulk_other',
            'password' => 'Tester#Pass2026',
            'name' => 'Other',
        ]);

        $this->actingAs($actor, 'admin');

        $this->assertFalse(AdminUserResource::canDelete($super));
        $this->assertFalse(AdminUserResource::canDelete($actor));
        $this->assertTrue(AdminUserResource::canDelete($other));

        Livewire::test(ListAdminUsers::class)
            ->callTableBulkAction('delete', [$super, $actor, $other]);

        $this->assertNotNull($super->fresh());
        $this->assertNotNull($actor->fresh());
        $this->assertNull($other->fresh());
    }

    private function superAdmin(): AdminUser
    {
        $user = AdminUser::query()->whereHas('roles', fn ($query) => $query->where('slug', 'administrator'))->first();
        if ($user instanceof AdminUser) {
            return $user;
        }

        $user = AdminUser::query()->create([
            'username' => 'bulk_super',
            'password' => 'Tester#Pass2026',
            'name' => 'Super',
        ]);
        $role = AdminRole::query()->firstOrCreate(['slug' => 'administrator'], ['name' => 'Administrator']);
        $user->roles()->attach($role);

        return $user;
    }

    /** @param  list<string>  $slugs */
    private function adminWith(array $slugs): AdminUser
    {
        $user = AdminUser::query()->create([
            'username' => 'bulk_actor',
            'password' => 'Tester#Pass2026',
            'name' => 'Actor',
        ]);
        $role = AdminRole::query()->create(['name' => 'Deleter', 'slug' => 'deleter-bulk']);
        $role->permissions()->sync(AdminPermission::query()->whereIn('slug', $slugs)->pluck('id'));
        $user->roles()->attach($role);

        return $user;
    }
}
