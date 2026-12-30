<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\Shop\DeliveryStatus;
use App\Enums\Shop\PaymentIntentStatus;
use App\Filament\Pages\ForumSettingsPage;
use App\Filament\Resources\Forum\Deliveries\Pages\ManageDeliveries;
use App\Filament\Resources\Forum\LatePayments\LatePaymentsResource;
use App\Filament\Resources\Forum\LatePayments\Pages\ManageLatePayments;
use App\Filament\Resources\Forum\Purchases\Pages\ManageForumPurchases;
use App\Filament\Resources\Shop\AfterSales\Pages\EditShopAfterSale;
use App\Filament\Resources\Shop\Orders\Pages\EditOrder;
use App\Filament\Resources\Shop\Orders\RelationManagers\DeliveriesRelationManager;
use App\Filament\Resources\Shop\Products\Pages\EditProduct;
use App\Models\Forum\ForumThread;
use App\Models\Forum\ForumThreadPurchase;
use App\Models\Shop\Customer;
use App\Models\Shop\Order;
use App\Models\Shop\OrderItem;
use App\Models\Shop\Product;
use App\Models\Shop\ShopAfterSale;
use App\Models\Shop\ShopDigitalDelivery;
use App\Models\Shop\ShopPaymentIntent;
use App\Support\Forum\ForumSettings;
use App\Support\Shop\Payment\ShopPayments;
use App\Support\Shop\ShopDigital;
use Filament\Actions\Testing\TestAction;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Livewire\Livewire;
use Tests\ForumAdminTestCase;

class ForumTradeAdminTest extends ForumAdminTestCase
{
    public function test_commerce_settings_save(): void
    {
        $this->get($this->adminUrl('forum-settings'))->assertOk()->assertSee(__('forum_commerce.settings_section'), false)->assertDontSee('forum_commerce.', false);

        Livewire::test(ForumSettingsPage::class)
            ->set('data.code_refund_policy', 'restock')
            ->set('data.digital_after_sale', 'review')
            ->set('data.digital_after_sale_days', 3)
            ->set('data.order_timeout_minutes', 15)
            ->set('data.membership_remind_days', 5)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('restock', ForumSettings::string('code_refund_policy'));
        $this->assertSame('review', ForumSettings::string('digital_after_sale'));
        $this->assertSame(3, ForumSettings::int('digital_after_sale_days'));
        $this->assertSame(15, ForumSettings::int('order_timeout_minutes'));
        $this->assertSame(5, ForumSettings::int('membership_remind_days'));
    }

    public function test_failed_deliveries_can_be_retried_from_admin(): void
    {
        $buyer = $this->member('adminbuyer');
        $vip = Product::query()->where('slug', 'forum-vip-month')->firstOrFail();
        $vip->membershipPlan->forceFill(['is_active' => false])->save();
        $order = $this->paidOrder($buyer, [$vip]);
        $delivery = $order->digitalDeliveries()->firstOrFail();
        $this->assertSame(DeliveryStatus::Failed, $delivery->status);

        $this->get($this->adminUrl('forum/deliveries'))->assertOk()->assertSee($order->number, false)->assertDontSee('forum_commerce.', false);
        $this->get($this->adminUrl('shop/orders/'.$order->id.'/edit'))->assertOk();

        $maxAttempts = max(1, (int) config('shop-payments.delivery.max_attempts', 5));
        $this->assertSame($maxAttempts, $delivery->fresh()->attempts);

        Livewire::test(ManageDeliveries::class)->callAction(TestAction::make('retry_delivery')->table($delivery));
        $this->assertSame($maxAttempts + 1, $delivery->fresh()->attempts);

        $vip->membershipPlan->forceFill(['is_active' => true])->save();
        Livewire::test(DeliveriesRelationManager::class, ['ownerRecord' => $order->fresh(), 'pageClass' => EditOrder::class])
            ->callAction(TestAction::make('retry_delivery')->table($delivery->fresh()));
        $this->assertSame(DeliveryStatus::Delivered, $delivery->fresh()->status);
        $this->assertSame(OrderStatus::Delivered, $order->fresh()->status);
    }

    public function test_admin_manages_paid_thread_and_item_refund(): void
    {
        $buyer = $this->member('threadbuyer');
        $thread = ForumThread::query()->where('price', '>', 0)->firstOrFail();
        $ebook = Product::query()->where('slug', 'forum-ebook')->firstOrFail();
        $order = $this->paidOrder($buyer, [$thread->paidProduct, $ebook]);
        $purchase = ForumThreadPurchase::query()->firstOrFail();

        Livewire::test(ManageForumPurchases::class)
            ->callAction(TestAction::make('paid_listing')->table($purchase))
            ->callAction(TestAction::make('paid_reprice')->table($purchase), ['price' => 20])
            ->assertHasNoActionErrors();
        $this->assertTrue($thread->fresh()->paid_unlisted);
        $this->assertEquals(20.0, (float) $thread->fresh()->price);

        $item = $order->orderItems()->where('product_id', $ebook->id)->firstOrFail();
        $sale = ShopAfterSale::query()->create([
            'number' => 'ASTEST1', 'order_id' => $order->id, 'customer_id' => $buyer->id,
            'type' => 'refund', 'status' => 'pending', 'reason' => 'x', 'amount' => $order->total_price,
        ]);
        $this->get($this->adminUrl('shop/after-sales'))->assertOk()->assertDontSee('forum_commerce.', false);
        Livewire::test(EditShopAfterSale::class, ['record' => $sale->getRouteKey()])
            ->fillForm(['order_item_id' => $item->id, 'status' => 'completed'])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertTrue($item->fresh()->isRefunded());
        $this->assertNull($purchase->fresh()->revoked_at);

        $code = Product::query()->where('slug', 'forum-gift-code')->firstOrFail();
        Livewire::test(EditProduct::class, ['record' => $code->getRouteKey()])
            ->fillForm(['code_refund_policy' => 'restock'])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame('restock', $code->fresh()->code_refund_policy);
    }

    public function test_admin_without_permission_cannot_open_deliveries(): void
    {
        $this->actingAs(AdminUser::query()->create(['username' => 'nobody', 'password' => 'password', 'name' => 'Nobody']), 'admin');
        $this->get($this->adminUrl('forum/deliveries'))->assertForbidden();
        $this->get($this->adminUrl('forum/late-payments'))->assertForbidden();
    }

    public function test_admin_handles_late_payments(): void
    {
        $buyer = $this->member('latebuyer');
        $order = $this->paidOrder($buyer, [Product::query()->where('slug', 'forum-ebook')->firstOrFail()]);
        $intent = ShopPaymentIntent::query()->where('order_id', $order->id)->firstOrFail();
        $intent->forceFill(['status' => PaymentIntentStatus::Unapplied])->save();

        $this->get($this->adminUrl('forum/late-payments'))->assertOk()->assertSee($order->number, false)->assertDontSee('forum_common.', false);
        $this->assertSame('1', LatePaymentsResource::getNavigationBadge());

        Livewire::test(ManageLatePayments::class)->callAction(TestAction::make('mark_refunded')->table($intent));
        $this->assertSame(PaymentIntentStatus::Refunded, $intent->fresh()->status);
        Livewire::test(ManageLatePayments::class)->assertActionHidden(TestAction::make('mark_refunded')->table($intent->fresh()));
    }

    /** @param  list<Product>  $products */
    private function paidOrder(Customer $buyer, array $products): Order
    {
        $order = Order::query()->create([
            'customer_id' => $buyer->id,
            'number' => 'T'.uniqid(),
            'total_price' => array_sum(array_map(fn (Product $p): float => (float) $p->price, $products)),
            'currency' => 'CNY',
            'shipping_price' => 0,
            'delivery_type' => ShopDigital::DELIVERY,
            'status' => OrderStatus::New,
            'payment_method' => 'demo_online',
        ]);
        foreach ($products as $product) {
            OrderItem::query()->create([
                'order_id' => $order->id, 'product_id' => $product->id, 'product_name' => $product->name,
                'qty' => 1, 'unit_price' => $product->price, 'product_kind' => $product->product_kind,
            ]);
        }
        ShopPayments::pay($order, 'demo_online', $buyer);
        $this->assertSame(count($products), ShopDigitalDelivery::query()->where('order_id', $order->id)->count());

        return $order->fresh();
    }
}
