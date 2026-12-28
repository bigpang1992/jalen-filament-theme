<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\ProductKind;
use App\Enums\Shop\CodeRefundPolicy;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumThread;
use App\Models\Shop\Customer;
use App\Models\Shop\Order;
use App\Models\Shop\OrderItem;
use App\Models\Shop\Payment;
use App\Models\Shop\Product;
use App\Models\Shop\ProductCategory;
use App\Support\Forum\ForumCatalog;
use App\Support\Shop\Fulfillment\VirtualCodeStock;
use App\Support\Shop\Payment\PaymentRegistry;
use App\Support\Shop\Payment\ShopPayments;
use App\Support\Shop\ShopDigital;
use App\Support\Shop\ShopFulfillment;
use App\Support\ShopMoney;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ForumCommerceSeeder extends Seeder
{
    public function run(): void
    {
        // 现有测试依赖演示订单与卡密的初始数量，演示交易只在非测试环境生成。
        if (! app()->runningUnitTests()) {
            $this->seedDemo();
        }
    }

    public function seedDemo(): void
    {
        if (! PaymentRegistry::find(PaymentMethod::DemoOnline->value) || Order::withTrashed()->where('number', 'like', 'JFDEMO%')->exists()) {
            return;
        }

        DB::transaction(function (): void {
            $ticket = $this->seedTicket();
            $buyer = $this->member('demo_buyer');
            $reader = $this->member('azhe');
            $thread = ForumThread::query()->where('price', '>', 0)->whereNotNull('paid_product_id')->with('paidProduct')->first();

            if ($buyer) {
                $order = $this->place('JFDEMO0001', $buyer, $ticket);
                $delivery = $order->digitalDeliveries()->first();
                if ($delivery) {
                    ShopFulfillment::reveal((int) $delivery->id, (int) $buyer->id);
                }
            }
            if ($reader && $thread?->paidProduct && ! $thread->isOwnedBy((int) $reader->id)) {
                $this->place('JFDEMO0002', $reader, $thread->paidProduct);
            }
        });
    }

    private function seedTicket(): Product
    {
        $product = Product::query()->firstOrCreate(['slug' => 'forum-workshop-ticket'], [
            'name' => '线上工作坊兑换券',
            'sku' => 'FORUMWORKSHOPTICKET',
            'description' => '支付后发放兑换券，未查看前退款可回库。',
            'price' => 39,
            'qty' => 0,
            'is_visible' => true,
            'type' => 'downloadable',
            'requires_shipping' => false,
            'published_at' => today(),
            'product_kind' => ProductKind::Virtual->value,
            'virtual_mode' => ShopDigital::MODE_CODE,
            'code_refund_policy' => CodeRefundPolicy::Restock->value,
        ]);
        $category = ProductCategory::query()->where('slug', ForumCatalog::CATEGORY)->value('id');
        if ($category) {
            $product->productCategories()->syncWithoutDetaching([$category]);
        }
        ShopDigital::importCodes($product, array_map(fn (int $n): string => sprintf('DEMO-TICKET-%04d', $n), range(1, 12)));

        return $product;
    }

    private function member(string $username): ?Customer
    {
        $id = ForumProfile::query()->where('username', $username)->value('customer_id');

        return $id ? Customer::query()->find($id) : null;
    }

    private function place(string $number, Customer $buyer, Product $product): Order
    {
        $order = Order::query()->create([
            'customer_id' => $buyer->id,
            'number' => $number,
            'total_price' => $product->price,
            'currency' => ShopMoney::code(),
            'shipping_price' => 0,
            'shipping_method' => ShopDigital::DELIVERY,
            'delivery_type' => ShopDigital::DELIVERY,
            'status' => OrderStatus::New,
            'payment_method' => PaymentMethod::DemoOnline->value,
            'receiver_name' => $buyer->name,
            'receiver_phone' => (string) $buyer->phone,
        ]);
        $item = OrderItem::query()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'sku_code' => $product->sku,
            'product_name' => $product->name,
            'qty' => 1,
            'unit_price' => $product->price,
            'product_kind' => $product->product_kind,
        ]);
        Payment::query()->create([
            'order_id' => $order->id,
            'reference' => 'PAY-'.$number,
            'provider' => 'demo',
            'method' => PaymentMethod::DemoOnline,
            'amount' => $order->total_price,
            'currency' => ShopMoney::enum(),
        ]);
        if (ShopDigital::usesCodes($product)) {
            VirtualCodeStock::reserve($product, $item);
        }
        ShopPayments::pay($order, PaymentMethod::DemoOnline->value, $buyer);

        return $order;
    }
}
