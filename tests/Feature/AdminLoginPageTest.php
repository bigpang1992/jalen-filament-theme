<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class AdminLoginPageTest extends TestCase
{
    public function test_login_page_returns_ok(): void
    {
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));

        // 直接跑 migrator，避免 RefreshDatabase 的 artisan 封装依赖未安装的 Mockery。
        Artisan::call('migrate', ['--force' => true]);

        $adminPath = trim((string) config('jalen-foundation.admin_path', 'j7p3w8'), '/');

        $this->assertNotSame('', $adminPath);
        $this->assertSame(env('ADMIN_PATH', 'j7p3w8'), $adminPath);

        $this->get('/'.$adminPath.'/login')->assertStatus(200);
    }
}
