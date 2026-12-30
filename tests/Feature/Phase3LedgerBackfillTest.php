<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Contracts\Shop\DigitalCatalogPort;
use App\Contracts\Shop\WalletLedgerPort;
use App\Models\Forum\ForumMembershipPlan;
use App\Models\Forum\ForumThread;
use App\Models\Shop\Order;
use App\Models\Shop\OrderItem;
use App\Models\Shop\Product;
use App\Support\ShopWallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\ForumTestCase;

final class Phase3LedgerBackfillTest extends ForumTestCase
{
    use RefreshDatabase;

    public function test_expand_tables_exist_and_legacy_debt_columns_are_removed(): void
    {
        $this->assertTrue(Schema::hasTable('shop_wallet_accounts'));
        $this->assertTrue(Schema::hasTable('forum_author_accounts'));
        $this->assertTrue(Schema::hasTable('order_adjustments'));
        $this->assertTrue(Schema::hasTable('forum_commerce_bindings'));
        $this->assertFalse(Schema::hasColumn('customers', 'wallet_debt'));
        $this->assertFalse(Schema::hasColumn('customers', 'forum_income_debt'));
    }

    public function test_backfill_command_is_idempotent_and_reconciles_to_zero_diff(): void
    {
        $member = $this->member('p3backfill');
        $product = Product::query()->where('slug', 'forum-ebook')->firstOrFail();
        $order = Order::query()->create([
            'customer_id' => $member->id,
            'number' => 'P3TEST001',
            'total_price' => 100,
            'currency' => 'CNY',
            'status' => 'new',
            'forum_credits_used' => 50,
            'forum_credit_discount' => 5.00,
        ]);
        $item = OrderItem::query()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'qty' => 1,
            'unit_price' => 100,
            'refund_credits' => 20,
        ]);

        DB::table('order_adjustments')->delete();
        DB::table('forum_commerce_bindings')->delete();

        $this->artisan('arch:backfill-phase3 --verify-only')->assertExitCode(1);
        $this->artisan('arch:backfill-phase3')->assertExitCode(0);
        $this->artisan('arch:backfill-phase3')->assertExitCode(0);
        $this->artisan('arch:backfill-phase3 --verify-only')->assertExitCode(0);

        $this->assertSame(50, (int) DB::table('order_adjustments')->where('order_id', $order->id)->where('order_item_id', 0)->where('provider', 'forum_credits')->value('units'));
        $this->assertSame(20, (int) DB::table('order_adjustments')->where('order_id', $order->id)->where('order_item_id', $item->id)->where('provider', 'forum_credits_refund')->value('units'));

        $paidThread = ForumThread::query()->whereNotNull('paid_product_id')->first();
        if ($paidThread) {
            $this->assertSame((int) $paidThread->paid_product_id, (int) DB::table('forum_commerce_bindings')->where('bindable_type', 'paid_thread')->where('bindable_id', $paidThread->id)->value('external_product_id'));
        }
        $planCount = ForumMembershipPlan::query()->count();
        if ($planCount > 0 && Product::query()->whereNotNull('membership_plan_id')->exists()) {
            $this->assertGreaterThan(0, DB::table('forum_commerce_bindings')->where('bindable_type', 'membership_plan')->count());
        }
    }

    public function test_isolated_debt_ledgers_and_commerce_bindings_work_without_customer_debt_columns(): void
    {
        $author = $this->member('p3author');
        $author->forceFill(['balance' => 0])->save();

        DB::transaction(function () use ($author): void {
            app(WalletLedgerPort::class)->clawbackAuthorIncome((int) $author->id, 30.00, null);
        });
        $this->assertEquals(30.00, app(WalletLedgerPort::class)->authorIncomeDebt((int) $author->id));

        DB::transaction(function () use ($author): void {
            app(WalletLedgerPort::class)->creditAuthorIncome((int) $author->id, 12.00, null);
        });
        $this->assertEquals(18.00, app(WalletLedgerPort::class)->authorIncomeDebt((int) $author->id));

        ShopWallet::addDebt((int) $author->id, 15.00);
        $this->assertEquals(15.00, ShopWallet::debtOf((int) $author->id));
        $this->assertEquals(15.00, $author->fresh()->walletDebt());

        $productId = app(DigitalCatalogPort::class)->syncPaidThreadProduct(99991, null, 'P3 Paid Thread', 19.90, 'excerpt');
        $this->assertSame($productId, (int) DB::table('forum_commerce_bindings')->where('bindable_type', 'paid_thread')->where('bindable_id', 99991)->value('external_product_id'));

        app(DigitalCatalogPort::class)->deletePaidThreadProduct($productId);
        $this->assertNull(DB::table('forum_commerce_bindings')->where('bindable_type', 'paid_thread')->where('bindable_id', 99991)->first());
    }
}
