<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Env;
use ReflectionProperty;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        $this->resetProcessEnvRepository();

        parent::setUp();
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
