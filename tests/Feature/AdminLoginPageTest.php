<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminLoginPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_returns_ok(): void
    {
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));

        $adminPath = trim((string) config('jalen-foundation.admin_path', 'j7p3w8'), '/');

        $this->assertNotSame('', $adminPath);
        $this->assertSame(env('ADMIN_PATH', 'j7p3w8'), $adminPath);

        $this->get('/'.$adminPath.'/login')->assertStatus(200);
    }
}
