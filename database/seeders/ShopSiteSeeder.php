<?php

namespace Database\Seeders;

use App\Models\Shop\Customer;
use App\Models\Shop\Product;
use App\Models\Shop\ProductCategory;
use App\Models\Shop\ProductSku;
use App\Models\Shop\ShopBanner;
use App\Models\Shop\ShopCoupon;
use App\Models\Shop\ShopFreightTemplate;
use App\Models\Shop\ShopSeckill;
use App\Support\ShopCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Jalen\FilamentTheme\Foundation\Models\SiteSetting;

class ShopSiteSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('products') || ! Schema::hasTable('product_categories')) {
            return;
        }

        $site = SiteSetting::query()->first() ?? new SiteSetting();
        $site->site_name = ShopCatalog::SITE_NAME;
        $site->phone = '400-000-2608';
        $site->email = 'shop@example.com';
        $site->contact_note = '演示商城客服时段：工作日 9:00–18:00。';
        $site->announcement = ShopCatalog::DEMO_ANNOUNCEMENT;
        $site->save();

        $ids = [];
        foreach (ShopCatalog::categories() as $i => $row) {
            $category = ProductCategory::query()->updateOrCreate(
                ['slug' => $row['slug']],
                [
                    'name' => $row['name'],
                    'description' => $row['name'],
                    'position' => $i + 1,
                    'is_visible' => true,
                    'parent_id' => null,
                ],
            );
            $ids[$row['slug']] = $category->id;
        }

        foreach (ShopCatalog::products() as $row) {
            $product = Product::query()->updateOrCreate(
                ['slug' => $row['slug']],
                [
                    'name' => $row['name'],
                    'sku' => strtoupper(str_replace('-', '', $row['slug'])),
                    'description' => '<p>'.$row['excerpt'].'</p><p>本商品为演示商城资料，价格与库存可在后台修改。</p>',
                    'qty' => $row['qty'],
                    'security_stock' => 2,
                    'featured' => $row['featured'],
                    'is_visible' => true,
                    'old_price' => $row['old_price'],
                    'price' => $row['price'],
                    'type' => 'deliverable',
                    'requires_shipping' => true,
                    'published_at' => $row['is_new'] ? now()->toDateString() : now()->subDays(40)->toDateString(),
                    'seo_title' => $row['name'],
                    'seo_description' => $row['excerpt'],
                    'group_enabled' => $row['slug'] === 'block-set',
                    'group_size' => 2,
                    'group_price' => $row['slug'] === 'block-set' ? 69.00 : null,
                ],
            );
            $categoryId = $ids[$row['category']] ?? null;
            if ($categoryId) {
                $product->productCategories()->sync([$categoryId]);
            }
        }

        Product::query()
            ->whereNotIn('slug', array_column(ShopCatalog::products(), 'slug'))
            ->update(['is_visible' => false]);
        ProductCategory::query()
            ->whereNotIn('slug', array_column(ShopCatalog::categories(), 'slug'))
            ->update(['is_visible' => false]);

        $this->seedMallExtras();
    }

    private function seedMallExtras(): void
    {
        if (Schema::hasTable('shop_freight_templates')) {
            ShopFreightTemplate::query()->updateOrCreate(
                ['name' => '默认运费'],
                ['fee' => 8, 'free_over' => 99, 'is_default' => true, 'is_active' => true],
            );
        }

        if (Schema::hasTable('shop_coupons')) {
            ShopCoupon::query()->updateOrCreate(
                ['code' => 'JQ10'],
                [
                    'name' => '满 50 减 10',
                    'type' => 'fixed',
                    'value' => 10,
                    'min_amount' => 50,
                    'total' => 0,
                    'per_customer' => 1,
                    'starts_at' => now()->subDay(),
                    'ends_at' => now()->addYear(),
                    'is_active' => true,
                ],
            );
            ShopCoupon::query()->updateOrCreate(
                ['code' => 'JQ95'],
                [
                    'name' => '全场 95 折',
                    'type' => 'percent',
                    'value' => 5,
                    'min_amount' => 80,
                    'total' => 0,
                    'per_customer' => 1,
                    'starts_at' => now()->subDay(),
                    'ends_at' => now()->addYear(),
                    'is_active' => true,
                ],
            );
        }

        if (Schema::hasTable('shop_banners')) {
            ShopBanner::query()->updateOrCreate(
                ['title' => '日常好物，明码标价'],
                [
                    'image' => '/images/shop/hero.svg',
                    'url' => '/zh_CN/products',
                    'sort' => 1,
                    'is_visible' => true,
                ],
            );
        }

        if (Schema::hasTable('product_skus')) {
            $tote = Product::query()->where('slug', 'canvas-tote')->first();
            if ($tote) {
                foreach ([['TOTE-KHAKI', '卡其'], ['TOTE-NAVY', '藏青']] as $i => [$sku, $label]) {
                    ProductSku::query()->updateOrCreate(
                        ['product_id' => $tote->id, 'sku' => $sku],
                        [
                            'specs_label' => $label,
                            'specs' => ['颜色' => $label],
                            'price' => 59.00,
                            'old_price' => 79.00,
                            'qty' => 20 + $i * 5,
                            'is_visible' => true,
                        ],
                    );
                }
            }

            $lamp = Product::query()->where('slug', 'desk-lamp')->first();
            if ($lamp) {
                foreach ([['LAMP-WARM', '暖光'], ['LAMP-COOL', '白光']] as [$sku, $label]) {
                    ProductSku::query()->updateOrCreate(
                        ['product_id' => $lamp->id, 'sku' => $sku],
                        [
                            'specs_label' => $label,
                            'specs' => ['色温' => $label],
                            'price' => 89.00,
                            'old_price' => 129.00,
                            'qty' => 18,
                            'is_visible' => true,
                        ],
                    );
                }
            }
        }

        if (Schema::hasTable('shop_seckills')) {
            $cable = Product::query()->where('slug', 'usb-c-cable')->first();
            if ($cable) {
                ShopSeckill::query()->updateOrCreate(
                    ['product_id' => $cable->id],
                    [
                        'price' => 19.90,
                        'qty' => 30,
                        'starts_at' => now()->subHour(),
                        'ends_at' => now()->addDays(7),
                        'is_active' => true,
                    ],
                );
            }
        }

        if (Schema::hasTable('customers') && Schema::hasColumn('customers', 'password')) {
            Customer::query()->updateOrCreate(
                ['email' => 'buyer@example.com'],
                [
                    'name' => '演示会员',
                    'phone' => '13800002608',
                    'password' => 'Shop@1234',
                    'points' => 800,
                    'invite_code' => 'JQDEMO01',
                ],
            );
        }
    }
}
