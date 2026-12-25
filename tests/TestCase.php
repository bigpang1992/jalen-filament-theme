<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Env;
use ReflectionProperty;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        $configCache = dirname(__DIR__).DIRECTORY_SEPARATOR.'bootstrap'.DIRECTORY_SEPARATOR.'cache'.DIRECTORY_SEPARATOR.'config.php';
        if (is_file($configCache)) {
            throw new RuntimeException(
                '检测到 bootstrap/cache/config.php，已阻止测试运行以防误删业务数据库。请先执行 php artisan config:clear。'
            );
        }

        $this->resetProcessEnvRepository();

        parent::setUp();
    }

    public function createApplication()
    {
        $app = parent::createApplication();

        $connection = (string) $app['config']->get('database.default');
        $database = (string) $app['config']->get("database.connections.{$connection}.database");

        if ($connection !== 'sqlite' || $database !== ':memory:') {
            throw new RuntimeException(
                sprintf(
                    '测试库必须为 sqlite :memory:，当前为 %s (%s)，已阻止运行以防误删业务数据。',
                    $connection,
                    $database,
                )
            );
        }

        return $app;
    }

    /** 绕过 url() 剥默认语言前缀，才能测 /zh_CN/... 的 301。 */
    protected function getWithLocalePrefix(string $path)
    {
        return $this->get(rtrim((string) config('app.url'), '/').'/'.ltrim($path, '/'));
    }

    protected function tearDown(): void
    {
        putenv('JALEN_SITE_KIND');
        unset($_ENV['JALEN_SITE_KIND'], $_SERVER['JALEN_SITE_KIND']);
        $this->resetProcessEnvRepository();

        parent::tearDown();
    }

    /** 每个用例重建 Env 仓库，避免上一用例 boot 后 putenv 改站点类型不生效。 */
    private function resetProcessEnvRepository(): void
    {
        $property = new ReflectionProperty(Env::class, 'repository');
        $property->setValue(null, null);
    }
}
