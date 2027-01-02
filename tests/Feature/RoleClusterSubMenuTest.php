<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Filament\Resources\Forum\MessageReports\MessageReportsResource;
use App\Filament\Resources\Shop\Attributes\ShopAttributeResource;
use App\Filament\Resources\Shop\Brands\BrandResource;
use App\Filament\Resources\Shop\Categories\CategoryResource;
use App\Filament\Resources\Shop\Orders\OrderResource;
use App\Filament\Resources\Shop\Products\ProductResource;
use App\Support\AppModules;
use App\Support\SiteKind;
use App\Support\SiteRuntime;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Once;
use Jalen\FilamentTheme\Foundation\Models\AdminMenu;
use Jalen\FilamentTheme\Foundation\Models\AdminPermission;
use Jalen\FilamentTheme\Foundation\Models\AdminRole;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Jalen\FilamentTheme\Foundation\Resources\AdminRoles\AdminRoleResource;
use Jalen\FilamentTheme\Foundation\Support\AdminPermissions;
use Tests\TestCase;

final class RoleClusterSubMenuTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        SiteRuntime::setKind(SiteKind::FORUM_SHOP, false);
        Once::flush();
        AppModules::applyRuntimeConfig();
        AdminPermissions::sync();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->seedShopCatalogMenus();
    }

    private function seedShopCatalogMenus(): void
    {
        $shopRootId = (int) (AdminMenu::query()->where('parent_id', 0)->where('extension', 'module:shop')->value('id') ?? 0);
        foreach ([
            ['title' => '商品', 'uri' => 'shop/products', 'order' => 101],
            ['title' => '商品分类', 'uri' => 'shop/categories', 'order' => 102],
            ['title' => '品牌', 'uri' => 'shop/brands', 'order' => 103],
            ['title' => '商品参数', 'uri' => 'shop/attributes', 'order' => 104],
        ] as $item) {
            AdminMenu::query()->firstOrCreate(
                ['uri' => $item['uri']],
                [
                    'parent_id' => $shopRootId,
                    'order' => $item['order'],
                    'title' => $item['title'],
                    'extension' => 'module:shop',
                    'show' => 0,
                ],
            );
        }
    }

    public function test_menu_tree_nests_cluster_subpages_and_message_reports_exists(): void
    {
        $tree = AdminRoleResource::menuTree();
        $foundProducts = null;

        foreach ($tree as $root) {
            foreach ($root['children'] ?? [] as $child) {
                foreach ($child['children'] ?? [] as $sub) {
                    if (($sub['meta'] ?? null) === '/shop/products') {
                        $foundProducts = $sub;
                    }
                }
            }
        }

        $this->assertNotNull($foundProducts);
        $this->assertTrue((bool) $foundProducts['selectable']);
        $this->assertIsInt($foundProducts['id']);
        $this->assertFalse((bool) $foundProducts['hidden']);

        $messageReports = AdminMenu::query()->where('uri', 'forum/message-reports')->first();
        $this->assertNotNull($messageReports);
        $this->assertSame('module:forum', $messageReports->extension);
        $this->assertFalse((bool) $messageReports->show);
    }

    public function test_legacy_cluster_only_role_keeps_all_subpages_accessible(): void
    {
        $user = $this->makeRoleUser('legacy_orders', ['shop.view'], ['shop/cluster-orders']);
        $this->actingAs($user, 'admin');

        $this->assertTrue(OrderResource::canViewAny());
    }

    public function test_fine_grained_subpage_selection_gates_tabs_and_direct_urls(): void
    {
        $user = $this->makeRoleUser(
            'catalog_partial',
            ['shop.view', 'forum.view'],
            ['shop/cluster-catalog', 'shop/products', 'shop/categories', 'forum/cluster-moderation', 'forum/message-reports'],
        );
        $this->actingAs($user, 'admin');

        $this->assertTrue(ProductResource::canViewAny());
        $this->assertTrue(CategoryResource::canViewAny());
        $this->assertFalse(BrandResource::canViewAny());
        $this->assertFalse(ShopAttributeResource::canViewAny());
        $this->assertTrue(MessageReportsResource::canViewAny());

        $panelPath = (string) config('jalen-foundation.admin_path', 'j7p3w8');
        $this->get('/'.$panelPath.'/shop/products')->assertOk();
        $this->get('/'.$panelPath.'/shop/brands')->assertForbidden();
        $this->get('/'.$panelPath.'/shop/attributes')->assertForbidden();
    }

    public function test_permission_only_role_without_menu_bindings_keeps_access(): void
    {
        $user = $this->makeRoleUser('perm_only_shop', ['shop.view'], []);
        $this->actingAs($user, 'admin');

        $this->assertTrue(ProductResource::canViewAny());
        $this->assertTrue(BrandResource::canViewAny());
    }

    public function test_message_reports_migration_is_idempotent(): void
    {
        $migration = require database_path('migrations/2026_12_30_000003_ensure_forum_message_reports_menu.php');
        $migration->up();
        $migration->up();

        $this->assertSame(1, AdminMenu::query()->where('uri', 'forum/message-reports')->count());
    }

    public function test_admin_user_roles_pivot_keys_are_aligned_with_schema(): void
    {
        // 制造 user_id 与 role_id 不相等的场景，防止外键/关联键反转被同 ID 掩盖
        $otherUser = AdminUser::query()->create([
            'username' => 'dummy_pivot_check',
            'password' => 'Tester#Pass2026',
            'name' => 'Dummy',
        ]);
        $user = $this->makeRoleUser('pivot_check', ['shop.view'], []);
        $role = AdminRole::query()->where('slug', 'pivot_check')->firstOrFail();

        $this->assertNotSame((int) $user->id, (int) $role->id);
        $this->assertTrue(
            DB::table('admin_role_users')
                ->where('user_id', (int) $user->id)
                ->where('role_id', (int) $role->id)
                ->exists()
        );
        $this->assertSame([(int) $role->id], $user->roles()->pluck('admin_roles.id')->map(fn ($id): int => (int) $id)->all());
        $this->assertSame([(int) $user->id], $role->users()->pluck('admin_users.id')->map(fn ($id): int => (int) $id)->all());
        $this->assertNotSame((int) $otherUser->id, (int) $user->id);
    }

    /**
     * @param  list<string>  $permSlugs
     * @param  list<string>  $menuUris
     */
    private function makeRoleUser(string $slug, array $permSlugs, array $menuUris): AdminUser
    {
        $role = AdminRole::query()->create(['name' => $slug, 'slug' => $slug]);
        $permIds = AdminPermission::query()->whereIn('slug', $permSlugs)->pluck('id')->all();
        $role->permissions()->sync($permIds);

        if ($menuUris !== []) {
            $menuIds = AdminMenu::query()->whereIn('uri', $menuUris)->pluck('id')->all();
            $role->menus()->sync($menuIds);
        }

        $user = AdminUser::query()->create([
            'username' => $slug.'_user',
            'password' => 'Tester#Pass2026',
            'name' => $slug,
        ]);
        $user->roles()->attach($role);

        return $user;
    }
}
