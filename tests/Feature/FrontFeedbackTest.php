<?php

namespace Tests\Feature;

use App\Models\Forum\ForumBoard;
use App\Models\Landing\LandingPage;
use App\Models\Shop\Product;
use App\Support\AppModules;
use App\Support\Feedback\FrontFields;
use App\Support\Feedback\FrontValidator;
use App\Support\FrontLocale;
use App\Support\SiteKind;
use App\Support\SiteRuntime;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Once;
use Illuminate\Support\ViewErrorBag;
use Tests\ForumTestCase;

class FrontFeedbackTest extends ForumTestCase
{
    public function test_checkout_without_address_shows_friendly_inline_errors(): void
    {
        $this->login($this->member('feedback'));
        $this->post('/cart', ['product_id' => Product::query()->where('slug', 'cotton-towel')->value('id'), 'qty' => 1]);

        $this->from('/checkout')->post('/checkout', ['name' => '张三', 'phone' => '13800000000', 'notes' => '放门口'])
            ->assertRedirect('/checkout')
            ->assertSessionHasErrors(['city' => '请填写城市。', 'street' => '请填写详细地址。']);
        $this->assertFriendly(session('errors'));

        $page = $this->get('/checkout')->assertOk();
        $page->assertSee('有 2 项需要修改')
            ->assertSee('href="#jf-field-city"', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('aria-describedby="jf-error-city"', false)
            ->assertSee('<span class="jf-field-error" id="jf-error-city" aria-hidden="true">请填写城市。</span>', false)
            ->assertSee('放门口')
            ->assertDontSee('address id')
            ->assertDontSee('address_id 不存在');
    }

    public function test_checkout_rejects_foreign_address_and_drops_bad_coupon(): void
    {
        $other = $this->member('other');
        $address = $other->shopAddresses()->create(['name' => '李四', 'phone' => '13900000000', 'city' => '甲市', 'street' => '乙路']);
        $this->login($this->member('mine'));
        $this->post('/cart', ['product_id' => Product::query()->where('slug', 'cotton-towel')->value('id'), 'qty' => 1]);

        $this->post('/checkout', ['address_id' => $address->id])
            ->assertSessionHasErrors(['address_id' => __('front_feedback.custom.address_missing')]);
        $this->get('/checkout')->assertOk();

        $this->get('/checkout?coupon_code=NOPE')->assertOk()
            ->assertSee('id="jf-error-coupon_code"', false)
            ->assertSee(__('front_feedback.custom.coupon_unusable'));
        $this->assertNull(session('shop_coupon'));

        $this->followingRedirects()->from('/checkout?coupon_code=NOPE')->post('/checkout', [])->assertOk()
            ->assertSee('id="jf-error-city"', false)
            ->assertDontSee('id="jf-error-coupon_code"', false);
    }

    public function test_main_forms_never_expose_raw_field_names(): void
    {
        foreach (['/login', '/register', '/forgot', '/reset/abc', '/cart', '/cart/update'] as $url) {
            $this->assertRejected($url, ['email' => 'bad', 'qty' => 'x', 'password' => '1', 'username' => '!!']);
        }

        $member = $this->member('forms');
        $this->login($member);
        $board = ForumBoard::query()->where('depth', '>', 0)->firstOrFail();
        $address = $member->shopAddresses()->create(['name' => '王五', 'phone' => '13700000000', 'city' => '丙市', 'street' => '丁路']);
        $bad = ['name' => '', 'phone' => '', 'city' => '', 'street' => '', 'amount' => 'x', 'current_password' => '', 'password' => '1'];
        foreach (['/account/profile', '/account/password', '/account/addresses', '/account/addresses/'.$address->id] as $url) {
            $this->assertRejected($url, $bad);
        }
        $this->assertRejected('/forum/new', ['board_id' => $board->id, 'title' => 'x', 'body' => '', 'price' => 'x', 'type_id' => 'x', 'product_id' => 'x', 'read_exp' => 'x', 'bounty' => 'x']);
        $this->assertRejected('/forum/drafts', ['title' => str_repeat('长', 130), 'board_id' => 'x', 'draft_id' => 'x']);
        $this->assertRejected('/forum/my/settings', ['pm_policy' => 'nobody', 'muted' => ['x']]);
        $this->login($this->demo('linxi'));
        $this->assertRejected('/forum/moderate/bulk', ['ids' => [1], 'action' => 'move']);
        $this->assertSame('请选择目标版块。', session('errors')->first('target_board_id'));
        $this->assertRejected('/forum/moderate/trash/1', ['action' => 'purge']);
    }

    public function test_cms_and_landing_forms_are_friendly(): void
    {
        SiteRuntime::setKind(SiteKind::LANDING);
        Once::flush();
        AppModules::applyRuntimeConfig();

        $this->assertRejected('/contact', ['email' => 'bad']);
        $page = LandingPage::query()->published()->firstOrFail();
        $this->assertRejected('/lp/'.$page->slug, ['email' => 'bad']);
        $this->get('/lp/'.$page->slug)->assertOk()->assertSee('id="jf-error-name"', false);
    }

    public function test_every_validated_front_field_has_a_label(): void
    {
        $fields = $this->validatedFields();
        $this->assertContains('invoice_tax_no', $fields);
        $this->assertContains('attachment_min_exp', $fields);
        foreach ($fields as $field) {
            $this->assertTrue(FrontFields::has($field) || FrontFields::isInternal($field), "缺少前台字段名称：{$field}");
        }

        foreach (FrontLocale::codes() as $locale) {
            app()->setLocale($locale);
            foreach ($fields as $field) {
                $validator = new FrontValidator(app('translator'), [], [$field => ['required']], [], []);
                $message = $validator->errors()->first($field);
                $this->assertStringNotContainsString(':attribute', $message);
                $this->assertStringNotContainsString('validation.', $message);
                if (str_contains($field, '_')) {
                    $this->assertStringNotContainsString($field, $message);
                }
                if ($locale !== 'en' && str_ends_with($field, '_id')) {
                    $this->assertStringNotContainsString(str_replace('_', ' ', $field), $message);
                }
            }
            $unknown = (new FrontValidator(app('translator'), [], ['mystery_field' => ['required']], [], []))->errors()->first();
            $this->assertStringNotContainsString('mystery', $unknown);
        }
    }

    public function test_all_locales_have_complete_feedback_copy(): void
    {
        $feedback = array_keys(Arr::dot(require lang_path('zh_CN/front_feedback.php')));
        $rules = array_keys(Arr::dot(Arr::except(require lang_path('en/validation.php'), ['attributes', 'custom'])));

        foreach (FrontLocale::codes() as $locale) {
            $copy = Arr::dot(require lang_path($locale.'/front_feedback.php'));
            $this->assertSame($feedback, array_keys($copy), $locale);
            foreach ($copy as $key => $value) {
                $this->assertNotSame('', trim((string) $value), "{$locale}.{$key}");
            }
            $validation = Arr::dot(Arr::except(require lang_path($locale.'/validation.php'), ['attributes', 'custom']));
            $this->assertSame([], array_values(array_diff($rules, array_keys($validation))), $locale);
            foreach ($validation as $key => $value) {
                $this->assertDoesNotMatchRegularExpression('/当.*不存在时|當.*不存在時|:value 时|is not present/', $value, "{$locale}.{$key}");
            }
        }
    }

    public function test_failed_forms_keep_input_without_passwords(): void
    {
        $this->from('/login')->post('/login', ['email' => 'nobody@example.com', 'password' => 'Secret123'])
            ->assertSessionHas('shop_error');
        $this->assertArrayNotHasKey('password', session()->getOldInput());
        $this->get('/login')->assertOk()
            ->assertSee('nobody@example.com')
            ->assertSee('id="jf-error-password"', false)
            ->assertSee('data-jf-live-error="jf-field-password"', false)
            ->assertDontSee('data-jf-summary', false)
            ->assertDontSee('jf-alert--summary', false)
            ->assertDontSee('class="jf-feedback', false)
            ->assertDontSee('Secret123');

        $member = $this->member('keep');
        $this->login($member);
        $first = $member->shopAddresses()->create(['name' => '甲', 'phone' => '1', 'city' => '甲市', 'street' => '甲路']);
        $second = $member->shopAddresses()->create(['name' => '乙', 'phone' => '2', 'city' => '乙市', 'street' => '乙路']);
        $this->from('/account/addresses')->post('/account/addresses/'.$second->id, ['name' => '改过的名字', 'phone' => '2', 'city' => '', 'street' => '乙路'])
            ->assertSessionHasErrors('city');
        $html = $this->get('/account/addresses')->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, '改过的名字'));
        $this->assertSame(1, substr_count($html, 'id="jf-error-city"'));
        $this->assertStringContainsString('value="'.$first->name.'"', $html);
    }

    public function test_success_flash_uses_shared_alert_and_admin_validation_is_untouched(): void
    {
        $this->login($this->member('flash'));
        $this->from('/account/addresses')->post('/account/addresses', ['name' => '甲', 'phone' => '1', 'city' => '甲市', 'street' => '甲路']);
        $this->get('/account/addresses')->assertOk()
            ->assertSee('jf-alert--success', false)
            ->assertSee('role="status"', false)
            ->assertSee('data-jf-autohide', false);

        $this->get('/'.trim((string) config('jalen-foundation.admin_path'), '/').'/login')->assertOk();
        $this->assertNotInstanceOf(FrontValidator::class, Validator::make([], ['foo_bar' => 'required']));
    }

    public function test_summary_banner_shows_only_when_needed(): void
    {
        $unanchored = view('front.partials.feedback', [
            'flashes' => [],
            'items' => [['message' => '全局错误', 'anchor' => null]],
            'hint' => null,
            'wide' => true,
        ])->render();
        $this->assertStringContainsString('jf-alert--error', $unanchored);
        $this->assertStringContainsString('全局错误', $unanchored);
        $this->assertStringNotContainsString('data-jf-summary', $unanchored);

        $flashAndSingle = view('front.partials.feedback', [
            'flashes' => [['type' => 'success', 'message' => '已保存']],
            'items' => [['message' => '请填写密码。', 'anchor' => 'jf-field-password']],
            'hint' => null,
            'wide' => true,
        ])->render();
        $this->assertStringContainsString('jf-alert--success', $flashAndSingle);
        $this->assertStringContainsString('data-jf-live-error="jf-field-password"', $flashAndSingle);
        $this->assertStringNotContainsString('data-jf-summary', $flashAndSingle);

        $hintedSingle = view('front.partials.feedback', [
            'flashes' => [],
            'items' => [['message' => '请填写城市。', 'anchor' => 'jf-field-city']],
            'hint' => '请选择收货地址或填写配送信息。',
            'wide' => true,
        ])->render();
        $this->assertStringContainsString('data-jf-summary', $hintedSingle);
        $this->assertStringContainsString('请选择收货地址或填写配送信息。', $hintedSingle);
        $this->assertStringNotContainsString('data-jf-live-error', $hintedSingle);

        $mixed = view('front.partials.feedback', [
            'flashes' => [],
            'items' => [
                ['message' => '全局错误', 'anchor' => null],
                ['message' => '请填写密码。', 'anchor' => 'jf-field-password'],
            ],
            'hint' => null,
            'wide' => true,
        ])->render();
        $this->assertStringContainsString('data-jf-summary', $mixed);
        $this->assertStringContainsString('href="#jf-field-password"', $mixed);
        $this->assertStringNotContainsString('data-jf-live-error', $mixed);
    }

    /** @param  array<string, mixed>  $payload */
    private function assertRejected(string $url, array $payload): void
    {
        $this->post($url, $payload)->assertSessionHasErrors();
        $this->assertFriendly(session('errors'));
    }

    private function assertFriendly(ViewErrorBag $bag): void
    {
        foreach ($bag->getBag('default')->messages() as $field => $messages) {
            foreach ($messages as $message) {
                $this->assertDoesNotMatchRegularExpression('/[A-Za-z_]{2,}/', str_replace('name@example.com', '', $message), "{$field}: {$message}");
                $this->assertStringNotContainsString('不存在时', $message);
            }
        }
    }

    /** @return list<string> */
    private function validatedFields(): array
    {
        $files = [
            ...File::allFiles(app_path('Http/Controllers/Front')),
            File::get(app_path('Support/Forum/ForumRegistration.php')),
            File::get(app_path('Support/Forum/Content/ForumContentInput.php')),
            File::get(app_path('Support/Forum/Play/ForumPlayHooks.php')),
            File::get(app_path('Support/Shop/ShopCheckoutInput.php')),
        ];
        $fields = [];
        foreach ($files as $file) {
            $source = is_string($file) ? $file : $file->getContents();
            preg_match_all("/'([a-z_]+)(?:\\.\\*)?' => \\[\\s*(?:'(?:required|nullable|file|image|integer|string|accepted|filled|prohibited)|\\\$|Rule::)/", $source, $matches);
            array_push($fields, ...$matches[1]);
        }

        return array_values(array_unique($fields));
    }
}
