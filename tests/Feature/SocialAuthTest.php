<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Shop\Customer;
use App\Models\Shop\CustomerSocialAccount;
use App\Support\Shop\SocialAuthService;
use App\Support\SiteKind;
use App\Support\SiteRuntime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Once;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\AbstractProvider as SocialiteProvider;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

final class SocialAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        SiteRuntime::setKind(SiteKind::SHOP, false);
        Once::flush();
    }

    public function test_disabled_provider_returns_404(): void
    {
        config(['social-auth.enabled' => false]);

        $this->get('/auth/google/redirect')->assertNotFound();
        $this->get('/auth/google/callback')->assertNotFound();
    }

    public function test_enabled_providers_render_on_pc_and_mobile_login_pages(): void
    {
        $this->enableGoogle();

        $this->get('/login')
            ->assertOk()
            ->assertSee('Google', false)
            ->assertSee('/auth/google/redirect', false);

        $this->withHeader('User-Agent', 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) Mobile')
            ->get('/login')
            ->assertOk()
            ->assertSee('Google', false)
            ->assertSee('/auth/google/redirect', false);
    }

    public function test_callback_creates_social_member_and_protects_last_unlink(): void
    {
        $this->enableGoogle();
        $this->mockSocialiteUser('google', 'g-1001', 'alice@example.com', 'Alice', true);

        $this->get('/auth/google/callback')
            ->assertRedirect(route('front.shop.account'));

        $customer = Customer::query()->where('email', 'alice@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($customer, 'shop');
        $this->assertTrue(SocialAuthService::isSocialOnly($customer));
        $this->assertDatabaseHas('customer_social_accounts', [
            'customer_id' => $customer->id,
            'provider' => 'google',
            'provider_id' => 'g-1001',
        ]);

        // 唯一登录方式不能直接解绑
        $this->actingAs($customer, 'shop')
            ->post('/account/social/google/unlink')
            ->assertRedirect()
            ->assertSessionHas('shop_error');
        $this->assertDatabaseCount('customer_social_accounts', 1);

        // 纯第三方注册会员首次设密无需 current_password
        $this->actingAs($customer, 'shop')
            ->post('/account/password', [
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
            ])
            ->assertRedirect()
            ->assertSessionHas('shop_ok');

        $this->assertFalse(SocialAuthService::isSocialOnly($customer->fresh()));

        // 设密后可安全解绑
        $this->actingAs($customer->fresh(), 'shop')
            ->post('/account/social/google/unlink')
            ->assertRedirect()
            ->assertSessionHas('shop_ok');
        $this->assertDatabaseCount('customer_social_accounts', 0);
    }

    public function test_unverified_email_cannot_hijack_existing_member(): void
    {
        $this->enableGoogle();
        Customer::factory()->create([
            'email' => 'victim@example.com',
            'password' => 'strong-password',
        ]);

        $this->mockSocialiteUser('google', 'g-attacker', 'victim@example.com', 'Attacker', false);

        $this->get('/auth/google/callback')
            ->assertRedirect(route('front.shop.login'))
            ->assertSessionHas('shop_error');

        $this->assertGuest('shop');
        $this->assertDatabaseCount('customer_social_accounts', 0);
    }

    public function test_verified_email_links_existing_member_and_rejects_cross_member_conflict(): void
    {
        $this->enableGoogle();
        $alice = Customer::factory()->create(['email' => 'verified@example.com', 'password' => 'pass1234']);
        $bob = Customer::factory()->create(['email' => 'bob@example.com', 'password' => 'pass1234']);

        $this->mockSocialiteUser('google', 'g-verified', 'verified@example.com', 'Alice', true, 2);

        $this->get('/auth/google/callback')
            ->assertRedirect(route('front.shop.account'));
        $this->assertAuthenticatedAs($alice, 'shop');
        $this->assertDatabaseHas('customer_social_accounts', [
            'customer_id' => $alice->id,
            'provider' => 'google',
            'provider_id' => 'g-verified',
        ]);

        // 另一个会员尝试绑定同一个 Google 账号应被拒绝
        $this->actingAs($bob, 'shop')
            ->get('/auth/google/callback')
            ->assertRedirect(route('front.shop.profile'))
            ->assertSessionHas('shop_error');

        $this->assertSame(
            $alice->id,
            CustomerSocialAccount::query()->where('provider', 'google')->where('provider_id', 'g-verified')->value('customer_id'),
        );
    }

    public function test_default_redirect_url_is_unprefixed_even_on_non_default_locale(): void
    {
        config([
            'social-auth.enabled' => true,
            'services.google.client_id' => 'test-google-id',
            'services.google.client_secret' => 'test-google-secret',
            'services.google.redirect' => '',
        ]);

        $capturedRedirect = null;
        $provider = Mockery::mock(SocialiteProvider::class);
        $provider->shouldReceive('scopes')->once()->andReturnSelf();
        $provider->shouldReceive('redirectUrl')->once()->withArgs(function (string $url) use (&$capturedRedirect): bool {
            $capturedRedirect = $url;

            return true;
        })->andReturnSelf();

        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

        app()->setLocale('en');
        SocialAuthService::makeDriver('google');

        $this->assertSame(url('/auth/google/callback'), $capturedRedirect);
        $this->assertStringNotContainsString('/en/auth/', (string) $capturedRedirect);
    }

    public function test_github_trusted_email_and_soft_deleted_customer_handling(): void
    {
        config([
            'social-auth.enabled' => true,
            'services.github.client_id' => 'test-gh-id',
            'services.github.client_secret' => 'test-gh-secret',
            'services.github.redirect' => 'https://example.test/auth/github/callback',
        ]);

        $member = Customer::factory()->create(['email' => 'gh@example.com', 'password' => 'pass1234']);

        // GitHub 原始响应通常不含 email_verified，应按 trust_verified_email 正常关联
        $ghUser = new SocialiteUser;
        $ghUser->map(['id' => 'gh-1', 'nickname' => 'ghuser', 'name' => 'GH User', 'email' => 'gh@example.com']);
        $ghUser->setRaw([]);

        $result = SocialAuthService::handleCallback('github', $ghUser);
        $this->assertSame($member->id, $result['customer']->id);

        // 软删除后再次用第三方登录应返回明确错误而非撞唯一索引或空指针
        $member->delete();
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('social_account_deleted');
        SocialAuthService::handleCallback('github', $ghUser);
    }

    private function enableGoogle(): void
    {
        config([
            'social-auth.enabled' => true,
            'services.google.client_id' => 'test-google-id',
            'services.google.client_secret' => 'test-google-secret',
            'services.google.redirect' => 'https://example.test/auth/google/callback',
        ]);
    }

    private function mockSocialiteUser(string $driver, string $id, string $email, string $name, bool $emailVerified, int $times = 1): void
    {
        $user = new SocialiteUser;
        $user->map([
            'id' => $id,
            'nickname' => $name,
            'name' => $name,
            'email' => $email,
            'avatar' => 'https://example.test/avatar.png',
        ]);
        $user->setRaw(['email_verified' => $emailVerified]);

        $provider = Mockery::mock(SocialiteProvider::class);
        $provider->shouldReceive('scopes')->times($times)->andReturnSelf();
        $provider->shouldReceive('redirectUrl')->andReturnSelf();
        $provider->shouldReceive('user')->times($times)->andReturn($user);

        Socialite::shouldReceive('driver')->with($driver)->times($times)->andReturn($provider);
    }
}
