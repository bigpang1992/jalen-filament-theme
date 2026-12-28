<?php

namespace Tests;

use App\Models\Shop\Customer;
use App\Models\Shop\Order;
use App\Models\Shop\Product;
use App\Support\AppModules;
use App\Support\Forum\ForumImages;
use App\Support\Forum\ForumProfiles;
use App\Support\Forum\ForumSettings;
use App\Support\SiteKind;
use App\Support\SiteRuntime;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Once;
use Illuminate\Testing\TestResponse;

abstract class MobileTestCase extends TestCase
{
    use RefreshDatabase;

    public const PHONE_UA = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1';

    public const DESKTOP_UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0 Safari/537.36';

    private string $isolatedRoot;

    protected function setUp(): void
    {
        parent::setUp();
        $this->isolatedRoot = storage_path('framework/testing/mobile-'.getmypid());
        File::deleteDirectory($this->isolatedRoot);
        foreach ([ForumImages::DISK, 'public'] as $disk) {
            Storage::set($disk, Storage::build(['driver' => 'local', 'root' => $this->isolatedRoot.'/'.$disk]));
        }
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->isolatedRoot);
        parent::tearDown();
    }

    protected function become(string $kind): void
    {
        SiteRuntime::setKind($kind);
        Once::flush();
        AppModules::applyRuntimeConfig();
        if ($kind === SiteKind::FORUM_SHOP) {
            ForumSettings::save(['pm_enabled' => true]);
            Once::flush();
        }
    }

    protected function mobile(string $url): TestResponse
    {
        Once::flush();

        return $this->withHeader('User-Agent', self::PHONE_UA)->get($url);
    }

    protected function desktop(string $url): TestResponse
    {
        Once::flush();

        return $this->withHeader('User-Agent', self::DESKTOP_UA)->get($url);
    }

    protected function member(string $name): Customer
    {
        $customer = Customer::query()->create(['name' => $name, 'email' => $name.'@example.com', 'password' => 'Shop@1234']);
        if (AppModules::hasForum()) {
            ForumProfiles::for($customer, $name);
        }

        return $customer->fresh();
    }

    protected function login(Customer $customer): static
    {
        Once::flush();

        return $this->actingAs($customer->fresh(), 'shop');
    }

    protected function addToCart(string $slug = 'cotton-towel'): void
    {
        $product = Product::query()->where('slug', $slug)->first() ?? Product::query()->firstOrFail();
        $this->post('/cart', ['product_id' => $product->id, 'qty' => 1])->assertRedirect();
    }

    protected function placeOrder(): Order
    {
        $this->addToCart();
        $this->post('/checkout', [
            'name' => '测试顾客',
            'phone' => '13800001111',
            'email' => 'mobile-buyer@example.com',
            'city' => '演示市',
            'street' => '演示路 8 号',
        ])->assertRedirect();

        return Order::query()->latest('id')->firstOrFail();
    }

    /**
     * @param  array<string, string>  $pages  URL => 页面名（不含 front. 前缀）
     */
    protected function assertPages(array $pages): void
    {
        foreach ($pages as $url => $page) {
            $this->assertMobileParity($url, $page);
        }
    }

    protected function assertMobileParity(string $url, string $page): string
    {
        $desktop = $this->desktop($url);
        $this->assertSame(200, $desktop->getStatusCode(), "电脑版 {$url} 返回 {$desktop->getStatusCode()}");
        $desktopHtml = (string) $desktop->getContent();
        $this->assertStringNotContainsString('data-jf-view="mobile"', $desktopHtml, $url);

        $mobile = $this->mobile($url);
        $this->assertSame(200, $mobile->getStatusCode(), "移动版 {$url} 返回 {$mobile->getStatusCode()}");
        $html = (string) $mobile->getContent();
        $this->assertStringContainsString('data-jf-view="mobile"', $html, "{$url} 未渲染移动版");
        $this->assertStringContainsString('data-jf-page="'.$page.'"', $html, "{$url} 页面名不符");
        $this->assertStringNotContainsString('css/front.css', strstr($html, '</head>', true) ?: '', $url);
        $this->assertDoesNotMatchRegularExpression('/front_mobile(_[a-z]+)?\.[a-z_]/', $html, "{$url} 缺少移动端文案");
        $this->assertStringNotContainsString('cdn.tailwindcss.com', $html);
        $this->assertStringNotContainsString('fonts.googleapis.com', $html);

        $d = $this->xpath($desktopHtml);
        $m = $this->xpath($html);
        $this->assertSame($this->seo($d), $this->seo($m), "{$url} 两端 SEO 不一致");

        $missing = array_values(array_diff($this->fields($d), $this->fields($m)));
        $this->assertSame([], $missing, "{$url} 移动版缺少表单字段");

        return $html;
    }

    private function xpath(string $html): DOMXPath
    {
        $doc = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8">'.$html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return new DOMXPath($doc);
    }

    /** @return array<string, list<string>> */
    private function seo(DOMXPath $x): array
    {
        $out = ['title' => [trim((string) $x->evaluate('string(//head/title)'))]];
        foreach ($x->query('//head/meta[@name or @property]') as $meta) {
            $key = $meta->getAttribute('name') ?: $meta->getAttribute('property');
            if ($key === 'viewport') {
                continue;
            }
            $out[$key][] = $meta->getAttribute('content');
        }
        foreach ($x->query('//head/link[@rel="canonical" or @rel="alternate"]') as $link) {
            $out[$link->getAttribute('rel').':'.$link->getAttribute('hreflang')][] = $link->getAttribute('href');
        }
        foreach ($x->query('//head/script[@type="application/ld+json"]') as $script) {
            $out['jsonld'][] = $script->textContent;
        }
        ksort($out);

        return $out;
    }

    /** @return list<string> 主内容区表单的 action + 字段名 */
    private function fields(DOMXPath $x): array
    {
        $forms = [];
        foreach ($x->query('//*[@id="jf-main"]//form') as $form) {
            /** @var DOMElement $form */
            $action = (string) parse_url($form->getAttribute('action'), PHP_URL_PATH);
            $method = strtolower($form->getAttribute('method') ?: 'get');
            $key = $method.' '.$action;
            $forms[$key] = true;
            $id = $form->getAttribute('id');
            $controls = iterator_to_array($x->query('.//input[@name]|.//select[@name]|.//textarea[@name]|.//button[@name]', $form));
            if ($id !== '') {
                foreach ($x->query('//*[@form="'.$id.'"][@name]') as $control) {
                    $controls[] = $control;
                }
            }
            foreach ($controls as $control) {
                $name = $control->getAttribute('name');
                if ($name === '_token') {
                    continue;
                }
                $forms[$key.' '.$name] = true;
            }
        }

        return array_keys($forms);
    }
}
