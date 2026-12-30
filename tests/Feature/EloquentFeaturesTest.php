<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Http\Resources\CustomerResource;
use App\Models\AiCs\AiCsSession;
use App\Models\Shop\Customer;
use App\Models\Shop\Order;
use App\Models\UrlRedirect;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Jalen\FilamentTheme\Foundation\Models\AdminRole;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class EloquentFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_fillable_blocks_internal_billing_and_debt_fields(): void
    {
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('customers', 'wallet_debt'));
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('customers', 'forum_income_debt'));

        $customer = Customer::factory()->create([
            'stripe_id' => null,
        ]);

        $customer->fill([
            'name' => 'Updated Name',
            'stripe_id' => 'cus_spoofed',
        ])->save();

        $fresh = $customer->fresh();
        $this->assertSame('Updated Name', $fresh->name);
        $this->assertSame(0.0, $fresh->walletDebt());
        $this->assertNull($fresh->stripe_id);
    }

    public function test_order_casts_paid_at_and_amounts(): void
    {
        $customer = Customer::factory()->create();
        $order = Order::query()->create([
            'customer_id' => $customer->id,
            'number' => 'ORDCAST01',
            'total_price' => '12.50',
            'status' => OrderStatus::New,
            'paid_at' => now(),
        ]);

        $fresh = $order->fresh();
        $this->assertInstanceOf(Carbon::class, $fresh->paid_at);
        $this->assertSame(12.5, $fresh->total_price);
    }

    public function test_ai_cs_session_prunable_deletes_only_expired_sessions(): void
    {
        config(['ai-cs.session_retention_days' => 30]);

        $old = AiCsSession::query()->create([
            'public_id' => (string) Str::uuid(),
            'visitor_hash' => hash('sha256', 'old'),
            'locale' => 'en',
            'ip_hash' => hash('sha256', '127.0.0.1'),
            'last_message_at' => now()->subDays(45),
        ]);
        $recent = AiCsSession::query()->create([
            'public_id' => (string) Str::uuid(),
            'visitor_hash' => hash('sha256', 'recent'),
            'locale' => 'en',
            'ip_hash' => hash('sha256', '127.0.0.1'),
            'last_message_at' => now()->subDays(5),
        ]);

        $this->artisan('model:prune', ['--model' => AiCsSession::class])->assertExitCode(0);

        $this->assertDatabaseMissing('ai_cs_sessions', ['id' => $old->id]);
        $this->assertDatabaseHas('ai_cs_sessions', ['id' => $recent->id]);
    }

    public function test_customer_resource_and_policies_enforce_contracts(): void
    {
        $owner = Customer::factory()->create(['name' => 'Owner', 'email' => 'owner@example.com', 'balance' => 500]);
        $other = Customer::factory()->create();
        $order = Order::query()->create([
            'customer_id' => $owner->id,
            'number' => 'ORDPOL01',
            'total_price' => 20,
            'status' => OrderStatus::New,
        ]);

        Sanctum::actingAs($owner);
        $this->getJson('/api/v1/me')
            ->assertOk()
            ->assertExactJson(['id' => $owner->id, 'name' => 'Owner', 'email' => 'owner@example.com', 'type' => 'Customer'])
            ->assertJsonMissingPath('balance')
            ->assertJsonMissingPath('wallet_debt');

        $this->assertSame(['id', 'name', 'email', 'type'], array_keys(CustomerResource::make($owner)->resolve(request())));

        $this->assertTrue(Gate::forUser($owner)->allows('view', $order));
        $this->assertFalse(Gate::forUser($other)->allows('view', $order));

        $redirect = UrlRedirect::register('/legacy-page', '/new-page');
        $nobody = AdminUser::query()->create(['username' => 'no_perm_admin', 'password' => 'password', 'name' => 'NoPerm']);
        $super = AdminUser::query()->create(['username' => 'super_perm_admin', 'password' => 'password', 'name' => 'Super']);
        $super->roles()->attach(AdminRole::query()->firstOrCreate(['slug' => 'administrator'], ['name' => 'Administrator']));

        $this->assertFalse(Gate::forUser($nobody)->allows('update', $redirect));
        $this->assertTrue(Gate::forUser($super)->allows('update', $redirect));
    }
}
