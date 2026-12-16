<?php

namespace Tests\Feature\Demo;

use App\Filament\Resources\Shop\Brands\BrandResource;
use App\Filament\Resources\Shop\Brands\Pages\ListBrands;
use App\Models\Shop\Brand;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Jalen\FilamentTheme\Foundation\Models\AdminPermission;
use Jalen\FilamentTheme\Foundation\Models\AdminRole;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Jalen\FilamentTheme\Foundation\Support\AdminPermissions;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * 越权回归：只有 shop.view 的角色不能进新建/编辑页，也不能点表格里的自定义动作。
 */
class DemoResourcePermissionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        AdminPermissions::sync();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_view_only_role_cannot_open_create_or_edit(): void
    {
        $brand = Brand::factory()->create();
        $this->actingAs($this->adminWith(['shop.view']), 'admin');

        $this->get(BrandResource::getUrl('index'))->assertOk();
        $this->get(BrandResource::getUrl('create'))->assertForbidden();
        $this->get(BrandResource::getUrl('edit', ['record' => $brand]))->assertForbidden();
    }

    public function test_role_without_view_cannot_list(): void
    {
        $this->actingAs($this->adminWith(['hr.view']), 'admin');

        $this->get(BrandResource::getUrl('index'))->assertForbidden();
    }

    public function test_custom_table_action_requires_update_permission(): void
    {
        $brand = Brand::factory()->create(['is_visible' => true]);

        $this->actingAs($this->adminWith(['shop.view']), 'admin');
        Livewire::test(ListBrands::class)
            ->assertActionHidden(TestAction::make('toggle_visibility')->table($brand));

        $this->actingAs($this->adminWith(['shop.view', 'shop.update']), 'admin');
        Livewire::test(ListBrands::class)
            ->assertActionVisible(TestAction::make('toggle_visibility')->table($brand))
            ->callAction(TestAction::make('toggle_visibility')->table($brand));

        $this->assertFalse((bool) $brand->refresh()->is_visible);
    }

    /**
     * @param  list<string>  $slugs
     */
    private function adminWith(array $slugs): AdminUser
    {
        $suffix = Str::lower(Str::random(6));
        $user = AdminUser::query()->create([
            'username' => 'tester_'.$suffix,
            'password' => 'Tester#Pass2026',
            'name' => 'Tester',
        ]);
        $role = AdminRole::query()->create(['name' => 'Role '.$suffix, 'slug' => 'role-'.$suffix]);
        $role->permissions()->sync(AdminPermission::query()->whereIn('slug', $slugs)->pluck('id'));
        $user->roles()->attach($role);

        return $user;
    }
}
