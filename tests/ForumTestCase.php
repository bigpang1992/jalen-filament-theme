<?php

namespace Tests;

use App\Models\Shop\Customer;
use App\Support\AppModules;
use App\Support\Forum\ForumImages;
use App\Support\Forum\ForumProfiles;
use App\Support\Forum\ForumSettings;
use App\Support\SiteKind;
use App\Support\SiteRuntime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Once;

abstract class ForumTestCase extends TestCase
{
    use RefreshDatabase;

    private string $isolatedRoot;

    protected function setUp(): void
    {
        parent::setUp();

        // 每个进程独立目录，并行跑测试时互不干扰。
        $this->isolatedRoot = storage_path('framework/testing/forum-'.getmypid());
        File::deleteDirectory($this->isolatedRoot);
        foreach ([ForumImages::DISK, 'public'] as $disk) {
            Storage::set($disk, Storage::build(['driver' => 'local', 'root' => $this->isolatedRoot.'/'.$disk]));
        }

        $this->beforeForumSeed();
        SiteRuntime::setKind(SiteKind::FORUM_SHOP);
        Once::flush();
        AppModules::applyRuntimeConfig();
        // 线上默认关闭私信；既有用例按功能开启后覆盖。
        ForumSettings::save(['pm_enabled' => true]);
        Once::flush();
    }

    protected function beforeForumSeed(): void {}

    protected function tearDown(): void
    {
        File::deleteDirectory($this->isolatedRoot);
        parent::tearDown();
    }

    protected function member(string $name): Customer
    {
        $customer = Customer::query()->create(['name' => $name, 'email' => $name.'@example.com', 'password' => 'Shop@1234']);
        ForumProfiles::for($customer, $name);

        return $customer->fresh();
    }

    protected function demo(string $username): Customer
    {
        return Customer::query()->whereHas('forumProfile', fn ($q) => $q->where('username', $username))->firstOrFail();
    }

    protected function login(Customer $customer): static
    {
        Once::flush();

        return $this->actingAs($customer->fresh(), 'shop');
    }
}
