<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Contracts\AdminAlertPort;
use App\Contracts\AdminUrlResolver;
use App\Contracts\ForumIdentityStatusPort;
use App\Contracts\ForumOrderRewardPort;
use App\Contracts\Shop\DigitalCatalogPort;
use App\Contracts\Shop\WalletLedgerPort;
use App\Contracts\TextModerationPort;
use App\Support\AiCs\AiCsLiveIndex;
use App\Support\AiCs\AiCsPrivateFacts;
use App\Support\TemplateApplier;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\TestCase;

/**
 * 架构边界适应度测试（CI 永久守门）：防止跨模块直写、包反向依赖与层反转回归。
 */
final class ArchitectureBoundariesTest extends TestCase
{
    public function test_contracts_and_tagged_providers_are_registered(): void
    {
        $this->assertInstanceOf(AdminUrlResolver::class, app(AdminUrlResolver::class));
        $this->assertInstanceOf(AdminAlertPort::class, app(AdminAlertPort::class));
        $this->assertInstanceOf(ForumOrderRewardPort::class, app(ForumOrderRewardPort::class));
        $this->assertInstanceOf(ForumIdentityStatusPort::class, app(ForumIdentityStatusPort::class));
        $this->assertInstanceOf(TextModerationPort::class, app(TextModerationPort::class));
        $this->assertInstanceOf(WalletLedgerPort::class, app(WalletLedgerPort::class));
        $this->assertInstanceOf(DigitalCatalogPort::class, app(DigitalCatalogPort::class));

        $this->assertNotEmpty(iterator_to_array(app()->tagged(AiCsLiveIndex::PROVIDER_TAG)));
        $this->assertNotEmpty(iterator_to_array(app()->tagged(AiCsPrivateFacts::PROVIDER_TAG)));
        $this->assertNotEmpty(iterator_to_array(app()->tagged(TemplateApplier::PROVIDER_TAG)));
    }

    public function test_package_does_not_leak_app_namespace(): void
    {
        foreach ($this->phpFiles('packages/jalen-filament-theme/src') as $path) {
            if (str_ends_with($path, 'Foundation/FoundationConfig.php')) {
                continue;
            }
            $src = (string) file_get_contents($path);
            $this->assertDoesNotMatchRegularExpression('/^\s*use\s+App\\\\/m', $src, "Package imports App\\ in {$path}");
            $this->assertStringNotContainsString("'App\\\\Filament\\\\'", $src, "Package hardcodes App\\Filament\\ in {$path}");
        }
    }

    public function test_domain_services_do_not_depend_on_filament_ui(): void
    {
        foreach ($this->phpFiles('app/Support') as $path) {
            if (str_contains($path, '/app/Support/Shared/')) {
                continue;
            }
            $src = (string) file_get_contents($path);
            $this->assertDoesNotMatchRegularExpression('/^\s*use\s+App\\\\Filament\\\\/m', $src, "Domain service depends on Filament UI in {$path}");
        }
    }

    public function test_no_direct_rbac_pivot_db_writes_in_app_support(): void
    {
        foreach ($this->phpFiles('app/Support') as $path) {
            $src = (string) file_get_contents($path);
            $this->assertDoesNotMatchRegularExpression(
                '/DB::table\(\s*[\'"]admin_role_(permissions|menu|users)[\'"]/',
                $src,
                "Direct RBAC pivot DB access in {$path}",
            );
        }
    }

    public function test_aics_does_not_import_other_domain_models(): void
    {
        foreach ($this->phpFiles('app/Support/AiCs') as $path) {
            $src = (string) file_get_contents($path);
            $this->assertDoesNotMatchRegularExpression(
                '/^\s*use\s+App\\\\Models\\\\(Cms|Landing|Shop|Forum)\\\\/m',
                $src,
                "AiCs imports foreign domain model in {$path}",
            );
        }
    }

    public function test_isolated_shop_and_forum_boundaries_stay_clean(): void
    {
        foreach (['app/Support/Shop/ShopOrderRewards.php', 'app/Support/Shop/ShopReviews.php'] as $rel) {
            $src = (string) file_get_contents(base_path($rel));
            $this->assertDoesNotMatchRegularExpression('/^\s*use\s+App\\\\(Models|Support)\\\\Forum\\\\/m', $src, "Shop leaks Forum in {$rel}");
        }

        $authorIncome = (string) file_get_contents(base_path('app/Support/Forum/ForumAuthorIncome.php'));
        $this->assertDoesNotMatchRegularExpression('/^\s*use\s+App\\\\(Models\\\\Shop\\\\|Support\\\\ShopWallet)/m', $authorIncome);

        $frontFields = (string) file_get_contents(base_path('app/Support/Feedback/FrontFields.php'));
        $this->assertDoesNotMatchRegularExpression('/^\s*use\s+App\\\\Support\\\\Forum\\\\/m', $frontFields);

        $settlement = (string) file_get_contents(base_path('app/Support/Shop/Payment/PaymentSettlement.php'));
        $this->assertStringContainsString('OrderPaidDomainEvent', $settlement);
    }

    public function test_decomposed_facades_stay_under_size_threshold(): void
    {
        $limits = [
            'app/Support/ShopCheckout.php' => 150,
            'app/Support/TemplateApplier.php' => 100,
            'app/Filament/Support/FrontI18nForm.php' => 300,
        ];
        foreach ($limits as $rel => $maxLines) {
            $lines = substr_count((string) file_get_contents(base_path($rel)), "\n") + 1;
            $this->assertLessThanOrEqual($maxLines, $lines, "{$rel} grew to {$lines} lines (limit {$maxLines})");
        }
    }

    /** @return list<string> */
    private function phpFiles(string $dir): array
    {
        $abs = base_path($dir);
        if (! is_dir($abs)) {
            return [];
        }
        $files = [];
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($abs, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $files[] = str_replace('\\', '/', $file->getPathname());
            }
        }
        sort($files);

        return $files;
    }
}
