<?php

namespace Tests\Feature\Mobile;

use App\Support\FrontLocale;
use App\Support\Mobile\FrontDevice;
use App\Support\Mobile\FrontView;
use App\Support\Mobile\MobileAssets;
use App\Support\SiteRuntime;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Once;
use Jalen\FilamentTheme\Foundation\Models\SiteSetting;
use Tests\MobileTestCase;

class FrontDeviceTest extends MobileTestCase
{
    public function test_device_detection(): void
    {
        $cases = [
            [self::PHONE_UA, null, true],
            ['Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 Chrome/130.0 Mobile Safari/537.36', null, true],
            ['Mozilla/5.0 (Android 14; Mobile; rv:130.0) Gecko/130.0 Firefox/130.0', null, true],
            ['Mozilla/5.0 (Linux; Android 14; SM-X710) AppleWebKit/537.36 Chrome/130.0 Safari/537.36', null, false],
            ['Mozilla/5.0 (iPad; CPU OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Version/17.0 Safari/604.1', null, false],
            [self::DESKTOP_UA, null, false],
            ['Symfony', null, false],
            [self::DESKTOP_UA, '?1', true],
            [self::PHONE_UA, '?0', false],
        ];
        foreach ($cases as [$agent, $hint, $expected]) {
            $server = ['HTTP_USER_AGENT' => $agent];
            if ($hint !== null) {
                $server['HTTP_SEC_CH_UA_MOBILE'] = $hint;
            }
            $this->assertSame($expected, FrontDevice::isPhone(Request::create('/', 'GET', [], [], [], $server)), $agent);
        }
    }

    public function test_default_request_stays_desktop_and_varies(): void
    {
        $response = $this->get('/about')->assertOk()->assertSee('css/front.css', false)->assertDontSee('data-jf-view="mobile"', false);
        $vary = $response->baseResponse->getVary();
        foreach (['User-Agent', 'Sec-CH-UA-Mobile', 'Cookie'] as $name) {
            $this->assertContains($name, $vary);
        }

        $this->assertMobileParity('/about', 'about');
        $this->assertNotContains('User-Agent', $this->mobile('/sitemap.xml')->baseResponse->getVary());
    }

    public function test_manual_switch_overrides_detection(): void
    {
        $cookie = FrontDevice::cookieName();
        $this->post('/view-mode', ['mode' => 'mobile', 'return' => '/about?x=1'])
            ->assertStatus(303)
            ->assertRedirect('/about?x=1')
            ->assertCookie($cookie, 'mobile');

        $this->withCookie($cookie, 'mobile')->get('/about')->assertSee('data-jf-view="mobile"', false);
        $this->withCookie($cookie, 'desktop')->mobile('/about')->assertDontSee('data-jf-view="mobile"', false);
        $this->withCookie($cookie, 'bogus')->mobile('/about')->assertSee('data-jf-view="mobile"', false);

        $this->post('/view-mode', ['mode' => 'auto', 'return' => '/about'])->assertCookieExpired($cookie);
        $this->post('/view-mode', ['mode' => 'tablet'])->assertStatus(422);
        $this->post('/en/view-mode', ['mode' => 'mobile', 'return' => '/en/about'])->assertRedirect('/en/about');
    }

    public function test_switch_rejects_open_redirects(): void
    {
        foreach (['https://evil.test', '//evil.test', '/\\evil.test', '/%2F%2Fevil.test', '/%5Cevil.test', "/\n/evil.test", 'javascript:alert(1)', ['x']] as $target) {
            $location = (string) $this->post('/view-mode', ['mode' => 'mobile', 'return' => $target])->headers->get('Location');
            $this->assertSame('/', $location, json_encode($target));
        }
    }

    public function test_switch_requires_csrf_outside_tests(): void
    {
        $this->app['env'] = 'production';
        $this->post('/view-mode', ['mode' => 'mobile'])->assertStatus(419);
        $this->app['env'] = 'testing';
    }

    public function test_disabled_flag_and_fallback(): void
    {
        config(['front-mobile.enabled' => false]);
        $this->mobile('/about')->assertOk()->assertDontSee('data-jf-view="mobile"', false)->assertDontSee('jf-view-mode', false);
        $this->post('/view-mode', ['mode' => 'mobile'])->assertNotFound();

        config(['front-mobile.enabled' => true]);
        $request = Request::create('/', 'GET', [], [], [], ['HTTP_USER_AGENT' => self::PHONE_UA]);
        $this->app->instance('request', $request);
        FrontDevice::detect($request);
        $this->assertSame('front.sitemap', FrontView::name('front.sitemap'));
        $this->assertTrue(FrontView::isFallback());
    }

    public function test_maintenance_page_is_mobile(): void
    {
        $site = SiteSetting::current();
        $site->front_maintenance = true;
        $site->save();
        Once::flush();

        $this->mobile('/')->assertStatus(503)->assertSee('data-jf-page="maintenance"', false);
        $this->desktop('/')->assertStatus(503)->assertSee('css/front.css', false);
    }

    public function test_rtl_and_copy(): void
    {
        SiteRuntime::setFrontLocales(true, 'zh_CN', FrontLocale::codes());
        Once::flush();
        $this->mobile('/ar/about')->assertOk()->assertSee('dir="rtl"', false);

        foreach (['front_mobile', 'front_mobile_content', 'front_mobile_shop', 'front_mobile_account', 'front_mobile_forum'] as $file) {
            $base = array_keys(Arr::dot(require lang_path("zh_CN/{$file}.php")));
            sort($base);
            foreach (FrontLocale::codes() as $locale) {
                $copy = Arr::dot(require lang_path("{$locale}/{$file}.php"));
                $keys = array_keys($copy);
                sort($keys);
                $this->assertSame($base, $keys, "{$locale}/{$file}");
                foreach ($copy as $key => $value) {
                    $this->assertNotSame('', trim((string) $value), "{$locale}/{$file}.{$key}");
                }
            }
        }
    }

    public function test_every_page_has_mobile_template_and_assets(): void
    {
        $base = resource_path('views/front');
        $pages = [];
        foreach (File::allFiles($base) as $file) {
            $path = str_replace('\\', '/', $file->getRelativePathname());
            if (str_starts_with($path, 'mobile/') || $path === 'forum/my/layout.blade.php' || ! str_contains($file->getContents(), '@extends(')) {
                continue;
            }
            $pages[] = str_replace('/', '.', substr($path, 0, -strlen('.blade.php')));
        }
        $this->assertGreaterThanOrEqual(81, count($pages));

        foreach ($pages as $page) {
            $this->assertTrue(view()->exists('front.mobile.'.$page), "缺少移动端页面 {$page}");
            foreach ([...MobileAssets::styles($page), ...MobileAssets::scripts($page)] as $asset) {
                $this->assertFileExists(public_path($asset));
            }
        }
        $this->assertTrue(view()->exists('front.mobile.maintenance'));
    }

    public function test_controllers_use_front_view(): void
    {
        foreach (File::allFiles(app_path('Http/Controllers/Front')) as $file) {
            $this->assertDoesNotMatchRegularExpression('/(?<!->)\bview\(\s*[\'"]front\./', $file->getContents(), $file->getFilename());
        }
    }
}
