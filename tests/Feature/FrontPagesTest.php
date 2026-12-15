<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class FrontPagesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // 前台 View composer 读 SiteSetting；sqlite :memory: 需先迁移。
        Artisan::call('migrate', ['--force' => true]);
    }

    public function test_home_returns_ok(): void
    {
        $this->get('/')->assertStatus(200);
    }

    public function test_about_returns_ok(): void
    {
        $this->get('/about')->assertStatus(200);
    }
}
