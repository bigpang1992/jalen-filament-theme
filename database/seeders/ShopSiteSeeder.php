<?php

namespace Database\Seeders;

use App\Models\Shop\Brand;
use App\Models\Shop\Customer;
use App\Models\Shop\Product;
use App\Models\Shop\ProductCategory;
use App\Models\Shop\ProductSku;
use App\Models\Shop\ShopArticle;
use App\Models\Shop\ShopAttribute;
use App\Models\Shop\ShopBanner;
use App\Models\Shop\ShopCoupon;
use App\Models\Shop\ShopCustomerGroup;
use App\Models\Shop\ShopFreightTemplate;
use App\Models\Shop\ShopPickupStore;
use App\Models\Shop\ShopProductAttribute;
use App\Models\Shop\ShopRmaReason;
use App\Models\Shop\ShopSeckill;
use App\Support\ShopCatalog;
use App\Support\ShopDemoAccount;
use App\Support\ShopPlaceholder;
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
        if (Schema::hasColumn($site->getTable(), 'notify_email')) {
            $site->notify_email = 'shop@example.com';
        }
        if (Schema::hasColumn($site->getTable(), 'currency_code')) {
            $site->currency_code = 'CNY';
        }
        if (Schema::hasColumn($site->getTable(), 'tax_rate')) {
            $site->tax_rate = 0;
        }
        $site->contact_note = '演示商城客服时段：工作日 9:00–18:00。';
        $site->announcement = ShopCatalog::DEMO_ANNOUNCEMENT;
        $site->save();

        $brandIds = $this->seedBrands();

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
                    'barcode' => strtoupper(str_replace('-', '', $row['slug'])),
                    'cost' => round(((float) $row['price']) * 0.6, 2),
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
                    'brand_id' => $brandIds[$row['featured'] ? 'jalen-select' : 'jalen-home'] ?? null,
                    ...(Schema::hasColumn('products', 'sales_count') ? ['sales_count' => $row['featured'] ? 80 : 12] : []),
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
        $keep = array_merge(
            array_column(ShopCatalog::categories(), 'slug'),
            ['towels', 'storage', 'bags', 'cables', 'tea', 'blocks'],
        );
        ProductCategory::query()
            ->whereNotIn('slug', $keep)
            ->update(['is_visible' => false]);

        $this->seedMallExtras();
    }

    /**
     * @return array<string, int>
     */
    private function seedBrands(): array
    {
        if (! Schema::hasTable('brands')) {
            return [];
        }

        $legacySlugs = [
            'jinqiao-select' => 'jalen-select',
            'jinqiao-home' => 'jalen-home',
        ];
        foreach ($legacySlugs as $old => $new) {
            $legacy = Brand::query()->where('slug', $old)->first();
            if ($legacy && ! Brand::query()->where('slug', $new)->exists()) {
                $legacy->forceFill(['slug' => $new])->save();
            }
        }

        $rows = [
            ['slug' => 'jalen-select', 'name' => 'Jalen优选'],
            ['slug' => 'jalen-home', 'name' => 'Jalen日用'],
        ];
        $ids = [];
        foreach ($rows as $i => $row) {
            $brand = Brand::query()->updateOrCreate(
                ['slug' => $row['slug']],
                [
                    'name' => $row['name'],
                    'website' => 'https://example.com',
                    'description' => '虚构演示品牌，可在后台修改。',
                    'is_visible' => true,
                    'position' => $i + 1,
                ],
            );
            $ids[$row['slug']] = $brand->id;
        }
        Brand::query()
            ->whereNotIn('slug', array_column($rows, 'slug'))
            ->update(['is_visible' => false]);

        return $ids;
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
            if (Schema::hasColumn('shop_coupons', 'is_register_gift')) {
                ShopCoupon::query()->updateOrCreate(
                    ['code' => 'JQNEW'],
                    [
                        'name' => '新会员满 30 减 5',
                        'type' => 'fixed',
                        'value' => 5,
                        'min_amount' => 30,
                        'total' => 0,
                        'per_customer' => 1,
                        'starts_at' => now()->subDay(),
                        'ends_at' => now()->addYear(),
                        'is_active' => true,
                        'is_register_gift' => true,
                    ],
                );
            }
        }

        if (Schema::hasTable('shop_banners')) {
            $banners = [
                ['日常好物，明码标价', '/images/shop/banners/hero-1.jpg', '/products', 1],
                ['茶礼与坚果', '/images/shop/banners/hero-3.jpg', '/products?category=food', 2],
                ['居家日用', '/images/shop/banners/promo-home.jpg', '/products?category=home-living', 3],
                ['食品茶饮', '/images/shop/banners/promo-food.jpg', '/products?category=food', 4],
            ];
            foreach ($banners as [$title, $image, $url, $sort]) {
                ShopBanner::query()->updateOrCreate(
                    ['title' => $title],
                    [
                        'image' => $image,
                        'url' => $url,
                        'sort' => $sort,
                        'is_visible' => true,
                    ],
                );
            }
            ShopBanner::query()
                ->where('image', 'like', '%.svg')
                ->update(['image' => '/images/shop/banners/hero-1.jpg']);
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
            $lamp = Product::query()->where('slug', 'desk-lamp')->first();
            if ($lamp) {
                ShopSeckill::query()->updateOrCreate(
                    ['product_id' => $lamp->id],
                    [
                        'price' => 69.00,
                        'qty' => 12,
                        'starts_at' => now()->addDay()->setTime(10, 0),
                        'ends_at' => now()->addDay()->setTime(12, 0),
                        'is_active' => true,
                    ],
                );
                if (Schema::hasColumn('products', 'member_price')) {
                    $lamp->forceFill(['member_price' => 79.00])->save();
                }
            }
        }

        if (Schema::hasTable('shop_pickup_stores')) {
            $legacyStore = ShopPickupStore::query()->where('name', '金桥优选演示自提点')->first();
            if ($legacyStore && ! ShopPickupStore::query()->where('name', 'Jalen优选演示自提点')->exists()) {
                $legacyStore->forceFill(['name' => 'Jalen优选演示自提点'])->save();
            }
            ShopPickupStore::query()->updateOrCreate(
                ['name' => 'Jalen优选演示自提点'],
                [
                    'city' => '演示市',
                    'address' => '演示园区自提路 8 号',
                    'phone' => '400-000-2608',
                    'hours' => '09:00-18:00',
                    'is_active' => true,
                    'sort' => 1,
                ],
            );
        }

        $groupId = $this->seedCustomerGroups();

        if (Schema::hasTable('customers') && Schema::hasColumn('customers', 'password')) {
            Customer::query()->updateOrCreate(
                ['email' => ShopDemoAccount::EMAIL],
                [
                    'name' => '演示会员',
                    'phone' => '13800002608',
                    'password' => ShopDemoAccount::PASSWORD,
                    'points' => 800,
                    'invite_code' => 'JQDEMO01',
                    ...(Schema::hasColumn('customers', 'balance') ? ['balance' => 200] : []),
                    ...(Schema::hasColumn('customers', 'customer_group_id') && $groupId ? ['customer_group_id' => $groupId] : []),
                ],
            );
        }

        $this->seedChildCategories();
        $this->seedArticles();
        $this->seedAttributes();
        $this->seedRmaReasons();
        $this->seedProductMedia();
    }

    private function seedProductMedia(): void
    {
        // 测试不复制演示图片，避免写入本地存储并拖慢播种。
        if (app()->runningUnitTests() || ! Schema::hasTable('media')) {
            return;
        }

        foreach (Product::query()->where('is_visible', true)->get() as $product) {
            $files = ShopPlaceholder::productFiles((string) $product->slug);
            if ($files === []) {
                continue;
            }

            $product->clearMediaCollection('product-images');
            foreach ($files as $relative) {
                $absolute = public_path('images/shop/'.$relative);
                if (! is_file($absolute)) {
                    continue;
                }
                $product->addMedia($absolute)
                    ->preservingOriginal()
                    ->usingFileName(basename($absolute))
                    ->toMediaCollection('product-images');
            }
        }
    }

    private function seedCustomerGroups(): ?int
    {
        if (! Schema::hasTable('shop_customer_groups')) {
            return null;
        }

        $normal = ShopCustomerGroup::query()->updateOrCreate(
            ['name' => '普通会员'],
            ['discount_percent' => 100, 'is_default' => true, 'is_active' => true, 'sort' => 1],
        );
        ShopCustomerGroup::query()->updateOrCreate(
            ['name' => '优选会员'],
            ['discount_percent' => 95, 'is_default' => false, 'is_active' => true, 'sort' => 2],
        );

        return $normal->id;
    }

    private function seedAttributes(): void
    {
        if (! Schema::hasTable('shop_attributes') || ! Schema::hasTable('shop_product_attributes')) {
            return;
        }

        $filterable = Schema::hasColumn('shop_attributes', 'is_filterable');
        $material = ShopAttribute::query()->updateOrCreate(
            ['name' => '材质'],
            array_filter(['sort' => 1, 'is_visible' => true, 'is_filterable' => $filterable ? true : null], fn ($value) => $value !== null),
        );
        $origin = ShopAttribute::query()->updateOrCreate(
            ['name' => '产地'],
            array_filter(['sort' => 2, 'is_visible' => true, 'is_filterable' => $filterable ? true : null], fn ($value) => $value !== null),
        );
        $pairs = [
            'cotton-towel' => ['纯棉', '演示产区'],
            'knit-scarf' => ['针织', '演示产区'],
            'canvas-tote' => ['帆布', '演示产区'],
            'storage-box' => ['塑料', '演示产区'],
            'desk-lamp' => ['金属', '演示产区'],
        ];
        foreach ($pairs as $slug => [$materialValue, $originValue]) {
            $product = Product::query()->where('slug', $slug)->first();
            if (! $product) {
                continue;
            }
            ShopProductAttribute::query()->updateOrCreate(
                ['product_id' => $product->id, 'shop_attribute_id' => $material->id],
                ['value' => $materialValue],
            );
            ShopProductAttribute::query()->updateOrCreate(
                ['product_id' => $product->id, 'shop_attribute_id' => $origin->id],
                ['value' => $originValue],
            );
        }
    }

    private function seedRmaReasons(): void
    {
        if (! Schema::hasTable('shop_rma_reasons')) {
            return;
        }

        foreach (['拍错规格', '商品破损', '与描述不符', '不想要了'] as $i => $name) {
            ShopRmaReason::query()->updateOrCreate(
                ['name' => $name],
                ['sort' => $i + 1, 'is_visible' => true],
            );
        }
    }

    private function seedChildCategories(): void
    {
        foreach (ShopCatalog::childCategories() as $i => $row) {
            $parentId = ProductCategory::query()->where('slug', $row['parent'])->value('id');
            if (! $parentId) {
                continue;
            }
            ProductCategory::query()->updateOrCreate(
                ['slug' => $row['slug']],
                [
                    'name' => $row['name'],
                    'description' => $row['name'],
                    'position' => $i + 1,
                    'is_visible' => true,
                    'parent_id' => $parentId,
                ],
            );
        }

        $map = [
            'cotton-towel' => 'towels',
            'storage-box' => 'storage',
            'canvas-tote' => 'bags',
            'usb-c-cable' => 'cables',
            'oolong-tin' => 'tea',
            'block-set' => 'blocks',
        ];
        foreach ($map as $productSlug => $categorySlug) {
            $product = Product::query()->where('slug', $productSlug)->first();
            $categoryId = ProductCategory::query()->where('slug', $categorySlug)->value('id');
            if ($product && $categoryId) {
                $product->productCategories()->syncWithoutDetaching([$categoryId]);
            }
        }
    }

    private function seedArticles(): void
    {
        if (! Schema::hasTable('shop_articles')) {
            return;
        }

        $rows = [
            ['news', 'open-notice', 'Jalen优选开业说明', '演示商城已开放分类、购物车与会员结算。', '<p>这是虚构演示资讯。可在后台「商城资讯」继续维护。</p>'],
            ['news', 'free-ship', '满 99 元包邮', '默认运费模板满额包邮，可在后台调整。', '<p>运费与包邮门槛以后台运费模板为准。</p>'],
            ['help', 'how-to-buy', '如何下单', '选规格、加入购物车、填写地址后提交。', '<p>商品详情可选规格。登录后可用地址簿、优惠券、积分和余额。</p>'],
            ['help', 'after-sale', '售后怎么申请', '发货后可申请仅退款或退货退款。', '<p>退货需填写寄回运单，商家确认收货后完成退款并回滚库存。</p>'],
            ['page', 'about', '关于我们', 'Jalen优选是虚构演示商城。', '<p>Jalen优选 / Jalen Select 为虚构演示店。地址、电话 400-000-2608 与邮箱 shop@example.com 均为演示信息。</p>'],
            ['page', 'shipping', '配送说明', '支持快递发货与到店自提。', '<p>默认运费以后台运费模板为准。结算时可选择快递或到店自提。</p>'],
            ['page', 'privacy', '隐私政策', '演示站仅保存下单所需资料。', '<p>演示环境不向第三方出售会员资料。正式上线前请替换为本店隐私政策。</p>'],
            ['page', 'terms', '使用条款', '下单即表示同意本演示条款。', '<p>本站为功能演示，支付不接真实渠道。商品与价格可在后台修改。</p>'],
        ];
        foreach ($rows as $i => [$kind, $slug, $title, $excerpt, $body]) {
            ShopArticle::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    'kind' => $kind,
                    'title' => $title,
                    'excerpt' => $excerpt,
                    'body' => $body,
                    'sort' => $i + 1,
                    'is_visible' => true,
                    'published_at' => now()->subDays(3 - min($i, 3)),
                ],
            );
        }
    }
}
