<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Env;
use Illuminate\Support\Facades\Http;
use ReflectionProperty;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /** 与 phpunit.mysql.xml 的 DB_DATABASE 保持一致。 */
    private const MYSQL_TEST_DATABASE = 'jalen_filament_test';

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

        // 防止自动化测试意外向真实外部接口发起 HTTP 请求。
        Http::preventStrayRequests();
    }

    public function createApplication()
    {
        $app = parent::createApplication();

        $connection = (string) $app['config']->get('database.default');
        $config = (array) $app['config']->get("database.connections.{$connection}", []);
        $database = (string) ($config['database'] ?? '');
        $allowed = match ($connection) {
            'sqlite' => ':memory:',
            'mysql' => self::MYSQL_TEST_DATABASE,
            default => null,
        };

        // DB_URL 会覆盖 database 配置，必须一并拒绝。
        if ($allowed === null || $database !== $allowed || filled($config['url'] ?? null)) {
            throw new RuntimeException(
                sprintf(
                    '测试库必须为 sqlite :memory: 或 mysql %s，当前为 %s (%s)，已阻止运行以防误删业务数据。',
                    self::MYSQL_TEST_DATABASE,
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
