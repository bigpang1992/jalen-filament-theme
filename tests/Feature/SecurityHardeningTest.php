<?php

namespace Tests\Feature;

use App\Filament\Pages\Auth\Login;
use App\Models\Shop\Customer;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Jalen\FilamentTheme\Ai\Support\AiEndpointGuard;
use Jalen\FilamentTheme\Foundation\Commands\DoctorCommand;
use Jalen\FilamentTheme\Foundation\Models\AdminPermission;
use Jalen\FilamentTheme\Foundation\Models\AdminRole;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Jalen\FilamentTheme\Foundation\Support\AdminPermissions;
use Jalen\FilamentTheme\Foundation\Support\AdminCredentials;
use Jalen\FilamentTheme\Foundation\Support\ProductionGuard;
use Jalen\FilamentTheme\Security\LoginCaptchaGate;
use Jalen\FilamentTheme\Support\HtmlSanitizer;
use Livewire\Livewire;
use Livewire\Mechanisms\HandleRequests\EndpointResolver;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    private string $adminPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminPath = trim((string) config('jalen-foundation.admin_path'), '/');
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_html_sanitizer_strips_scripts_handlers_and_dangerous_urls(): void
    {
        $clean = HtmlSanitizer::clean(
            '<p onclick="x()">正文<script>alert(1)</script></p><a href="javascript:alert(1)">a</a><img src="x" onerror="y()">'
        );

        $this->assertStringContainsString('正文', $clean);
        $this->assertStringNotContainsString('<script', $clean);
        $this->assertStringNotContainsString('onclick', $clean);
        $this->assertStringNotContainsString('onerror', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
    }

    public function test_admin_ip_whitelist_hides_panel_from_other_ips(): void
    {
        config(['security.admin.allowed_ips' => ['10.9.8.7']]);
        $this->get('/'.$this->adminPath.'/login')->assertNotFound();

        config(['security.admin.allowed_ips' => ['127.0.0.1']]);
        $this->get('/'.$this->adminPath.'/login')->assertOk();
    }

    public function test_front_livewire_is_not_blocked_by_admin_ip_whitelist(): void
    {
        config(['security.admin.allowed_ips' => ['10.9.8.7']]);
        $script = EndpointResolver::scriptPath();

        $this->get('/'.$this->adminPath.'/login')->assertNotFound();
        $this->withHeader('Referer', url('/about'))
            ->get($script)
            ->assertOk();
        $this->withHeader('Referer', url('/'.$this->adminPath.'/login'))
            ->get($script)
            ->assertNotFound();
        $this->withHeader('Referer', '')
            ->get($script)
            ->assertOk();
        $this->withHeader('Referer', '')
            ->post($script)
            ->assertNotFound();
        config(['security.admin.allowed_ips' => []]);
    }

    public function test_doctor_warns_when_production_https_lacks_trusted_proxies(): void
    {
        $this->app['env'] = 'production';
        config([
            'app.url' => 'https://shop.example.test',
            'app.debug' => false,
            'security.trusted_proxies' => '',
            'security.headers.hsts' => true,
        ]);

        $rows = collect((new DoctorCommand)->snapshot(true));
        $proxy = $rows->firstWhere('label', 'TRUSTED_PROXIES');
        $this->assertIsArray($proxy);
        $this->assertSame('WARN', $proxy['status']);
        $this->assertStringContainsString('TRUSTED_PROXIES', $proxy['detail']);
        $this->assertStringContainsString('命令行无法读取', $proxy['detail']);
    }

    public function test_non_super_admin_cannot_see_whitelist_ips_in_audit_log(): void
    {
        config(['security.admin.allowed_ips' => []]);
        $log = storage_path('logs/security-audit-test.log');
        file_put_contents($log, '[2026-12-29 10:00:00] testing.WARNING: admin_denied {"ip":"198.51.100.7","path":"/j7p3w8"}'."\n");

        try {
            AdminPermissions::sync();
            $user = AdminUser::query()->create([
                'username' => 'sec_viewer',
                'password' => 'Tester#Pass2026',
                'name' => 'Viewer',
            ]);
            $role = AdminRole::query()->create(['name' => 'Sec', 'slug' => 'sec-viewer']);
            $role->permissions()->sync(AdminPermission::query()->where('slug', 'settings.manage')->pluck('id'));
            $user->roles()->attach($role);

            $this->actingAs($user, 'admin')
                ->get('/'.$this->adminPath.'/security-overview')
                ->assertOk()
                ->assertDontSee('203.0.113.9', false)
                ->assertDontSee('198.51.100.7', false);
        } finally {
            @unlink($log);
        }
    }

    public function test_csp_omits_unsafe_eval_on_front_and_allows_it_on_admin(): void
    {
        $front = (string) $this->get('/')->headers->get('Content-Security-Policy');
        $admin = (string) $this->get('/'.$this->adminPath.'/login')->headers->get('Content-Security-Policy');

        $this->assertNotSame('', $front);
        $this->assertStringNotContainsString('unsafe-eval', $front);
        $this->assertStringContainsString('unsafe-eval', $admin);
    }

    public function test_initial_password_forces_profile_page_when_enforced(): void
    {
        config(['security.force_initial_password_change' => true]);
        $user = $this->superAdmin(AdminCredentials::INITIAL_PASSWORD);

        $this->actingAs($user, 'admin')
            ->get('/'.$this->adminPath)
            ->assertRedirect(Filament::getProfileUrl());

        $user->update(['password' => 'Changed#Pass2026']);
        $this->flushSession();

        $this->actingAs($user->refresh(), 'admin')
            ->get('/'.$this->adminPath)
            ->assertOk();
    }

    public function test_failed_login_flags_captcha_by_ip_and_username(): void
    {
        $this->superAdmin('Right#Pass2026', 'boss');

        Livewire::test(Login::class)
            ->set('data.username', 'boss')
            ->set('data.password', 'wrong-password')
            ->call('authenticate')
            ->assertHasErrors()
            ->assertSet('captchaRequired', true);

        $this->assertTrue(LoginCaptchaGate::required('127.0.0.1'));
        $this->assertTrue(LoginCaptchaGate::required('203.0.113.9', 'BOSS'), '换 IP 同用户名仍要验证码');
        $this->assertFalse(LoginCaptchaGate::required('203.0.113.9', 'other'));

        LoginCaptchaGate::clear('127.0.0.1', 'boss');
        $this->assertFalse(LoginCaptchaGate::required('127.0.0.1', 'boss'));
    }

    public function test_login_is_throttled_per_ip(): void
    {
        config(['captcha.disable' => true, 'security.limits.admin_login_ip_per_minute' => 2]);
        $this->superAdmin('Right#Pass2026', 'boss');

        $login = Livewire::test(Login::class)
            ->set('data.username', 'boss')
            ->set('data.password', 'wrong-password');

        $login->call('authenticate')->assertHasErrors();
        $login->call('authenticate')->assertHasErrors();

        $login->set('data.password', 'Right#Pass2026')
            ->call('authenticate')
            ->assertNotified();

        $this->assertGuest('admin');
    }

    public function test_block_suspicious_requests_is_narrow(): void
    {
        $this->get('/.env')->assertNotFound();
        $this->get('/wp-login.php')->assertNotFound();
        $this->get('/backup.sql')->assertNotFound();
        $this->withHeader('User-Agent', 'sqlmap/1.7')->get('/')->assertNotFound();

        $this->withHeader('User-Agent', 'python-requests/2.31')->get('/')->assertOk();
        $this->get('/templates')->assertOk();
    }

    public function test_captcha_route_is_rate_limited(): void
    {
        config(['security.limits.captcha_per_minute' => 2]);

        $this->get('/captcha/default')->assertOk();
        $this->get('/captcha/default')->assertOk();
        $this->get('/captcha/default')->assertStatus(429);
    }

    public function test_ai_endpoint_guard_blocks_private_and_non_http_targets(): void
    {
        config(['jalen-ai.allow_private_hosts' => false, 'jalen-ai.require_https' => true]);

        $this->assertNotNull(AiEndpointGuard::violation('ftp://1.1.1.1/v1'));
        $this->assertNotNull(AiEndpointGuard::violation('http://1.1.1.1/v1'));
        $this->assertNotNull(AiEndpointGuard::violation('https://127.0.0.1/v1'));
        $this->assertNotNull(AiEndpointGuard::violation('https://169.254.169.254/latest'));
        $this->assertNotNull(AiEndpointGuard::violation('https://localhost/v1'));
        $this->assertNull(AiEndpointGuard::violation('https://1.1.1.1/v1'));

        config(['jalen-ai.allow_private_hosts' => true, 'jalen-ai.require_https' => false]);
        $this->assertNull(AiEndpointGuard::violation('http://127.0.0.1:11434/v1'));
    }

    public function test_demo_app_key_fails_doctor_in_strict_mode(): void
    {
        $demoKey = (string) collect(config('jalen-foundation.demo_app_keys'))->first();
        $this->assertNotSame('', $demoKey);

        config(['app.key' => $demoKey]);
        $this->assertTrue(ProductionGuard::usesDemoAppKey());
        $this->artisan('jalen:doctor', ['--strict' => true])->assertExitCode(1);

        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        $this->assertFalse(ProductionGuard::usesDemoAppKey());
    }

    public function test_default_admin_path_fails_doctor_when_strict(): void
    {
        config([
            'app.key' => 'base64:'.base64_encode(random_bytes(32)),
            'jalen-foundation.admin_path' => 'j7p3w8',
            'mail.default' => 'array',
        ]);

        $this->artisan('jalen:doctor', ['--strict' => true])
            ->expectsOutputToContain('ADMIN_PATH')
            ->assertExitCode(1);
    }

    public function test_production_doctor_fails_log_mailer_and_demo_member_password(): void
    {
        $this->app['env'] = 'production';
        config([
            'app.debug' => false,
            'app.key' => 'base64:'.base64_encode(random_bytes(32)),
            'jalen-foundation.admin_path' => 'panel-secret-path',
            'mail.default' => 'log',
            'captcha.disable' => false,
        ]);

        Customer::query()->create([
            'name' => '演示会员',
            'email' => 'buyer@example.com',
            'phone' => '13800002608',
            'password' => 'Shop@1234',
        ]);

        $this->artisan('jalen:doctor', ['--strict' => true])
            ->expectsOutputToContain('MAIL_MAILER')
            ->expectsOutputToContain('演示会员口令')
            ->assertExitCode(1);
    }

    public function test_reset_password_command_rotates_password_and_mfa(): void
    {
        $user = $this->superAdmin('Old#Pass2026', 'boss');
        $user->forceFill(['app_authentication_secret' => 'SECRETSECRET'])->save();

        $this->artisan('jalen:admin:reset-password', ['username' => 'boss', '--password' => 'New#Pass2026', '--disable-mfa' => true])
            ->assertExitCode(0);

        $user->refresh();
        $this->assertTrue(Hash::check('New#Pass2026', $user->password));

        $this->assertNull($user->app_authentication_secret);

        $this->artisan('jalen:admin:reset-password', ['username' => 'nobody'])->assertExitCode(1);
    }

    public function test_profile_page_offers_two_factor_setup(): void
    {
        $this->assertTrue(Filament::getPanel('admin')->hasMultiFactorAuthentication());

        $this->actingAs($this->superAdmin('Right#Pass2026'), 'admin')
            ->get(Filament::getProfileUrl())
            ->assertOk()
            ->assertSee(__('filament-panels::auth/pages/edit-profile.multi_factor_authentication.label'));
    }

    private function superAdmin(string $password, string $username = 'root_tester'): AdminUser
    {
        $user = AdminUser::query()->create([
            'username' => $username,
            'password' => $password,
            'name' => 'Tester',
        ]);

        $role = AdminRole::query()->firstOrCreate(['slug' => 'administrator'], ['name' => 'Administrator']);
        $user->roles()->attach($role);

        return $user;
    }
}
