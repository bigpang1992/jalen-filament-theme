<?php

namespace Database\Seeders;

use App\Enums\ProductKind;
use App\Models\Forum\ForumBoard;
use App\Models\Forum\ForumGroup;
use App\Models\Forum\ForumMembershipPlan;
use App\Models\Forum\ForumModerator;
use App\Models\Forum\ForumPost;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumSensitiveWord;
use App\Models\Forum\ForumSetting;
use App\Models\Forum\ForumThread;
use App\Models\Forum\ForumThreadType;
use App\Models\Shop\Customer;
use App\Models\Shop\Product;
use App\Models\Shop\ProductCategory;
use App\Models\Shop\ShopCustomerGroup;
use App\Support\Forum\ForumActor;
use App\Support\Forum\ForumCatalog;
use App\Support\Forum\ForumEngagement;
use App\Support\Forum\ForumImages;
use App\Support\Forum\ForumModeration;
use App\Support\Forum\ForumPosting;
use App\Support\Forum\ForumProfiles;
use App\Support\Forum\ForumRewards;
use App\Support\Forum\ForumSettings;
use App\Support\Forum\ForumShopDemo;
use App\Support\Forum\ForumThreadInput;
use App\Support\Shop\ShopDigital;
use App\Support\ShopDemoAccount;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Once;
use Illuminate\Support\Str;
use Jalen\FilamentTheme\Foundation\Models\SiteSetting;

class ForumShopSiteSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('forum_boards')) {
            return;
        }

        $this->seedBrand();
        if (! ForumSetting::query()->exists()) {
            ForumSettings::save(['credit_redeem_enabled' => true]);
        }

        $this->seedGroups();
        $this->seedDigitalProducts();

        if (ForumBoard::query()->exists()) {
            Once::flush();

            return;
        }

        $boards = $this->seedBoards();
        $types = $this->seedTypes($boards);
        $members = $this->seedMembers();
        $moderator = $members['linxi'];
        foreach (['community', 'market', 'knowledge'] as $slug) {
            ForumModerator::query()->create(['board_id' => $boards[$slug]->id, 'customer_id' => $moderator->customer_id]);
        }
        ForumSensitiveWord::query()->firstOrCreate(['word' => '违禁示例词'], ['action' => ForumSensitiveWord::REPLACE, 'replacement' => '***']);
        Once::flush();

        $this->seedThreads($boards, $types, $members);
        Once::flush();
        $this->call([ForumSocialSeeder::class, ForumContentSeeder::class, ForumPlaySeeder::class, ForumCommerceSeeder::class]);
        Once::flush();
    }

    private function seedBrand(): void
    {
        $site = SiteSetting::query()->first() ?? new SiteSetting;
        $site->site_name = ForumCatalog::SITE_NAME;
        $site->phone = '400-000-3618';
        $site->email = 'community@example.com';
        if (Schema::hasColumn($site->getTable(), 'notify_email')) {
            $site->notify_email = 'community@example.com';
        }
        $site->contact_note = '演示社区客服时段：工作日 9:00–18:00。';
        $site->announcement = ForumCatalog::ANNOUNCEMENT;
        $site->save();
    }

    private function seedGroups(): void
    {
        if (ForumGroup::query()->exists()) {
            return;
        }
        $shopGroupId = ShopCustomerGroup::query()->where('is_default', false)->orderBy('id')->value('id');
        foreach (ForumShopDemo::groups() as $i => $row) {
            ForumGroup::query()->create([
                'name' => $row['name'],
                'i18n' => ForumShopDemo::i18n(['name' => $row['name']], ['name' => $row['names']]),
                'is_level' => true,
                'min_exp' => $row['min_exp'],
                'daily_thread_limit' => $row['threads'],
                'daily_reply_limit' => $row['replies'],
                'shop_customer_group_id' => empty($row['discount']) ? null : $shopGroupId,
                'sort' => $i + 1,
            ]);
        }
        ForumGroup::query()->create([
            'name' => 'VIP 会员',
            'i18n' => ForumShopDemo::i18n(['name' => 'VIP 会员'], ['name' => ['VIP', 'VIP', 'VIP', 'VIP', 'VIP会員', 'عضو مميز']]),
            'is_level' => false,
            'sort' => 10,
        ]);
    }

    private function seedDigitalProducts(): void
    {
        $category = ProductCategory::query()->updateOrCreate(
            ['slug' => ForumCatalog::CATEGORY],
            ['name' => '数字内容', 'description' => '数字内容', 'position' => 99, 'is_visible' => true, 'parent_id' => null],
        );
        [$month, $year] = $this->seedPlans();

        $rows = [
            'forum-ebook' => ['社区写作手册（电子版）', '一份整理好的社区写作与排版手册，支付后立即查看。', 19.9, [
                'product_kind' => ProductKind::Virtual->value,
                'virtual_mode' => ShopDigital::MODE_CONTENT,
                'virtual_content' => "演示电子手册\n下载地址：https://example.com/ebook\n提取码：DEMO-2026",
            ]],
            'forum-gift-code' => ['社区礼品兑换码', '支付后自动发放一枚唯一兑换码。', 29.0, [
                'product_kind' => ProductKind::Virtual->value,
                'virtual_mode' => ShopDigital::MODE_CODE,
            ]],
            'forum-vip-month' => ['社区 VIP 月卡', '30 天 VIP 权益：商城折扣与 VIP 用户组。', 15.0, [
                'product_kind' => ProductKind::Membership->value,
                'membership_plan_id' => $month->id,
            ]],
            'forum-vip-year' => ['社区 VIP 年卡', '365 天 VIP 权益：商城折扣并免费阅读付费帖。', 128.0, [
                'product_kind' => ProductKind::Membership->value,
                'membership_plan_id' => $year->id,
            ]],
        ];

        foreach ($rows as $slug => [$name, $excerpt, $price, $extra]) {
            $product = Product::query()->updateOrCreate(['slug' => $slug], [
                'name' => $name,
                'sku' => strtoupper(str_replace('-', '', $slug)),
                'description' => $excerpt,
                'price' => $price,
                'qty' => 9999,
                'featured' => true,
                'sales_count' => 120,
                'is_visible' => true,
                'type' => 'downloadable',
                'requires_shipping' => false,
                'published_at' => today(),
                'seo_title' => $name,
                'seo_description' => $excerpt,
                ...$extra,
            ]);
            $product->productCategories()->sync([$category->id]);
            if (($extra['virtual_mode'] ?? null) === ShopDigital::MODE_CODE) {
                ShopDigital::importCodes($product, array_map(fn (int $n): string => sprintf('DEMO-GIFT-%04d', $n), range(1, 20)));
            }
        }
    }

    /** @return array{0: ForumMembershipPlan, 1: ForumMembershipPlan} */
    private function seedPlans(): array
    {
        $vip = ForumGroup::query()->where('is_level', false)->orderBy('id')->value('id');
        $make = fn (string $name, array $names, string $desc, string $en, array $attrs): ForumMembershipPlan => ForumMembershipPlan::query()->firstOrCreate(
            ['name' => $name],
            [
                'description' => $desc,
                'i18n' => ForumShopDemo::i18n(['name' => $name, 'description' => $desc], ['name' => $names, 'description' => [$en]]),
                'forum_group_id' => $vip,
                ...$attrs,
            ],
        );

        return [
            $make('VIP 月卡', ['VIP Monthly', 'VIP mensual', 'VIP mensuel', 'VIP Monat', 'VIP月額', 'VIP شهري'], '30 天社区 VIP', '30 days of community VIP', ['duration_days' => 30, 'shop_pay_percent' => 95, 'sort' => 1]),
            $make('VIP 年卡', ['VIP Yearly', 'VIP anual', 'VIP annuel', 'VIP Jahr', 'VIP年額', 'VIP سنوي'], '365 天社区 VIP，畅读付费帖', '365 days of VIP with free paid threads', ['duration_days' => 365, 'shop_pay_percent' => 90, 'free_paid_threads' => true, 'sort' => 2]),
        ];
    }

    /** @return array<string, ForumBoard> */
    private function seedBoards(): array
    {
        $boards = [];
        foreach (ForumShopDemo::boards() as $i => $row) {
            $boards[$row['slug']] = ForumBoard::query()->create([
                'parent_id' => $row['parent'] ? $boards[$row['parent']]->id : null,
                'slug' => $row['slug'],
                'name' => $row['name'],
                'description' => $row['description'],
                'i18n' => ForumShopDemo::i18n(
                    ['name' => $row['name'], 'description' => $row['description']],
                    ['name' => $row['names'], 'description' => [$row['en']]],
                ),
                'access_mode' => $row['access'] ?? ForumBoard::ACCESS_PUBLIC,
                'is_visible' => true,
                'sort' => $i + 1,
            ]);
        }

        return $boards;
    }

    /**
     * @param  array<string, ForumBoard>  $boards
     * @return array<string, int>
     */
    private function seedTypes(array $boards): array
    {
        $types = [];
        foreach (ForumShopDemo::types() as $slug => $rows) {
            foreach ($rows as $i => [$name, $names]) {
                $types[$slug.':'.$name] = (int) ForumThreadType::query()->create([
                    'board_id' => $boards[$slug]->id,
                    'name' => $name,
                    'i18n' => ForumShopDemo::i18n(['name' => $name], ['name' => $names]),
                    'sort' => $i + 1,
                ])->id;
            }
        }

        return $types;
    }

    /** @return array<string, ForumProfile> */
    private function seedMembers(): array
    {
        $members = [];
        foreach (ForumShopDemo::members() as $username => $row) {
            $customer = Customer::withTrashed()->firstOrCreate(
                ['email' => $row['email']],
                ['name' => $username, 'password' => Str::random(32)],
            );
            if ($customer->trashed()) {
                $customer->restore();
            }
            $members[$username] = $this->prepareProfile($customer, $username, $row['exp'], $row['signature'], 0);
        }

        $buyer = Customer::query()->where('email', ShopDemoAccount::EMAIL)->first();
        if ($buyer) {
            $members['buyer'] = $this->prepareProfile($buyer, 'demo_buyer', 120, '演示会员账号', 500);
        }

        return $members;
    }

    private function prepareProfile(Customer $customer, string $username, int $exp, string $signature, int $credit): ForumProfile
    {
        $profile = ForumProfiles::for($customer, ForumProfiles::isUsernameTaken($username) ? null : $username);
        $profile->forceFill(['signature' => $signature])->save();
        ForumRewards::awardExp((int) $customer->id, $exp, ForumRewards::ADJUST, 'demo:'.$customer->id);
        ForumRewards::changeCredit((int) $customer->id, $credit, ForumRewards::ADJUST, 'adjust:demo:'.$customer->id);

        return $profile->refresh()->load('group');
    }

    /**
     * @param  array<string, ForumBoard>  $boards
     * @param  array<string, int>  $types
     * @param  array<string, ForumProfile>  $members
     */
    private function seedThreads(array $boards, array $types, array $members): void
    {
        $products = Product::query()->whereIn('slug', array_filter(array_column(ForumShopDemo::threads(), 'product')))->pluck('id', 'slug');
        $moderator = new ForumActor(customerId: (int) $members['linxi']->customer_id);
        $rows = ForumShopDemo::threads();

        foreach ($rows as $i => $row) {
            $author = $members[$row['author']] ?? $members['azhe'];
            $images = $row['images'] ?? [];
            $thread = ForumPosting::createThread($author, $boards[$row['board']], new ForumThreadInput(
                title: $row['title'],
                body: $this->withImage($author, $row['body'], $images['body'] ?? null),
                typeId: isset($row['type']) ? ($types[$row['board'].':'.$row['type']] ?? null) : null,
                price: (float) ($row['price'] ?? 0),
                preview: isset($row['preview']) ? $this->withImage($author, $row['preview'], $images['preview'] ?? null) : null,
                productId: isset($row['product']) ? ($products[$row['product']] ?? null) : null,
                pollOptions: $row['poll'] ?? [],
            ));
            $this->backdate($thread, (count($rows) - $i) * 3, 40 + $i * 37);

            foreach ($row['replies'] as [$replier, $body]) {
                if (isset($members[$replier])) {
                    ForumPosting::reply($members[$replier], $thread, $this->withImage($members[$replier], $body, $images['reply'] ?? null));
                }
            }
            if (! empty($row['sticky'])) {
                ForumModeration::applyToThread($thread, ForumModeration::STICKY, $moderator, '演示置顶');
            }
            if (! empty($row['digest'])) {
                ForumModeration::applyToThread($thread, ForumModeration::DIGEST, $moderator, '演示精华');
                ForumEngagement::toggleFavorite($members['azhe'], $thread);
            }
        }
    }

    private function withImage(ForumProfile $owner, string $markdown, ?string $source): string
    {
        $file = $source ? public_path('images/shop/'.$source) : '';
        if ($file === '' || ! is_file($file)) {
            return $markdown;
        }
        // 测试只有在隔离了私有磁盘时才写入演示图片，避免污染真实存储。
        if (app()->runningUnitTests() && ! $this->hasIsolatedDisk()) {
            return $markdown;
        }

        return $markdown."\n\n![image](".ForumImages::storeBytes((int) $owner->customer_id, (string) file_get_contents($file), 'jpg').')';
    }

    private function hasIsolatedDisk(): bool
    {
        $normalize = static fn (string $path): string => rtrim(str_replace('\\', '/', $path), '/');

        return $normalize(Storage::disk(ForumImages::DISK)->path('')) !== $normalize((string) config('filesystems.disks.'.ForumImages::DISK.'.root'));
    }

    private function backdate(ForumThread $thread, int $hours, int $views): void
    {
        $at = now()->subHours($hours);
        ForumThread::query()->whereKey($thread->id)->update(['created_at' => $at, 'last_posted_at' => $at, 'view_count' => $views]);
        ForumPost::query()->where('thread_id', $thread->id)->update(['created_at' => $at]);
        ForumBoard::query()->where('last_thread_id', $thread->id)->update(['last_posted_at' => $at]);
    }
}
