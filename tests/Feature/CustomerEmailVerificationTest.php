<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mail\CustomerVerifyEmailMail;
use App\Models\Shop\Customer;
use App\Support\Shop\CustomerEmailVerification;
use App\Support\Shop\SocialAuthService;
use App\Support\SiteKind;
use App\Support\SiteRuntime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Once;
use Laravel\Socialite\Two\User as SocialiteUser;
use Tests\TestCase;

final class CustomerEmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        SiteRuntime::setKind(SiteKind::SHOP, false);
        Once::flush();
    }

    public function test_registration_queues_verification_email_and_signed_link_verifies(): void
    {
        Mail::fake();

        $this->post('/register', [
            'name' => 'Verify User',
            'email' => 'verify-me@example.com',
            'phone' => '13800001111',
            'password' => 'secret123',
        ])->assertRedirect(route('front.shop.account'));

        $customer = Customer::query()->where('email', 'verify-me@example.com')->firstOrFail();
        $this->assertFalse($customer->hasVerifiedEmail());

        Mail::assertQueued(CustomerVerifyEmailMail::class, fn (CustomerVerifyEmailMail $mail): bool => $mail->hasTo('verify-me@example.com'));

        // 未验证会员在 PC 与 Mobile 个人中心看到重发入口
        $this->get('/account')->assertOk()->assertSee('/account/email/verify/resend', false);
        $this->withHeader('User-Agent', 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) Mobile')
            ->get('/account')->assertOk()->assertSee('/account/email/verify/resend', false);

        // 篡改签名拒绝
        $signedUrl = CustomerEmailVerification::signedUrl($customer);
        $this->get($signedUrl.'tampered')->assertForbidden();
        $this->assertFalse($customer->fresh()->hasVerifiedEmail());

        // 合法签名验证通过
        $this->get($signedUrl)
            ->assertRedirect(route('front.shop.account'))
            ->assertSessionHas('shop_ok');
        $this->assertTrue($customer->fresh()->hasVerifiedEmail());
    }

    public function test_resend_is_rate_limited_and_blocks_wrong_member_on_verify(): void
    {
        Mail::fake();

        $alice = Customer::factory()->create(['email' => 'alice-v@example.com']);
        $bob = Customer::factory()->create(['email' => 'bob-v@example.com']);

        $this->actingAs($alice, 'shop')->post('/account/email/verify/resend')->assertRedirect();
        $this->actingAs($alice, 'shop')->post('/account/email/verify/resend')->assertRedirect();
        Mail::assertQueued(CustomerVerifyEmailMail::class, 1);

        // 另一个已登录会员不能替别人点验证链接
        $url = CustomerEmailVerification::signedUrl($alice);
        $this->actingAs($bob, 'shop')
            ->get($url)
            ->assertRedirect(route('front.shop.account'))
            ->assertSessionHas('shop_error');
        $this->assertFalse($alice->fresh()->hasVerifiedEmail());
    }

    public function test_verified_oauth_signup_marks_email_verified_automatically(): void
    {
        config([
            'social-auth.enabled' => true,
            'services.google.client_id' => 'gid',
            'services.google.client_secret' => 'gsecret',
        ]);

        $user = new SocialiteUser;
        $user->map(['id' => 'g-ver-1', 'name' => 'G User', 'email' => 'oauth-ver@example.com']);
        $user->setRaw(['email_verified' => true]);

        $result = SocialAuthService::handleCallback('google', $user);
        $this->assertTrue($result['customer']->fresh()->hasVerifiedEmail());
    }
}
