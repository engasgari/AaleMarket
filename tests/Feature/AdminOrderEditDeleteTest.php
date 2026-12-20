<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Admin\Livewire\Orders\OrderIndex;
use App\Modules\Admin\Livewire\Orders\OrderShow;
use App\Modules\Catalog\Models\Product;
use App\Modules\Identity\Models\Role;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Inventory\Services\InventoryService;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Enums\PaymentStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminOrderEditDeleteTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_edit_and_delete_orders_in_any_status(): void
    {
        $admin = $this->adminUser();
        $customer = User::factory()->create(['mobile' => '09123330001', 'status' => 'active']);
        $warehouse = Warehouse::query()->create([
            'name' => 'انبار تست',
            'code' => 'TEST-ORD',
            'is_active' => true,
            'is_default' => true,
        ]);
        $product = Product::query()->create([
            'name' => 'کالای سفارش',
            'slug' => 'order-product',
            'sku' => 'SKU-ORD-1',
            'selling_price' => 100000,
            'status' => 'published',
        ]);

        $inventory = app(InventoryService::class);
        $inventory->stockIn($warehouse->id, $product->id, 10);

        $reserved = $this->makeOrder($customer, $product, OrderStatus::PaymentReview, PaymentStatus::Pending, 'AALE-TEST-RES');
        $inventory->reserve($warehouse->id, $product->id, 2, null, null, $reserved->id);

        $sold = $this->makeOrder($customer, $product, OrderStatus::Delivered, PaymentStatus::Paid, 'AALE-TEST-SOLD');
        $reservation = $inventory->reserve($warehouse->id, $product->id, 3, null, null, $sold->id);
        $inventory->consumeReservation($reservation);

        $this->assertSame(5, $inventory->availableQuantity($product->id));

        $this->actingAs($admin);

        Livewire::test(OrderIndex::class)
            ->assertSee('ویرایش')
            ->assertSee('حذف')
            ->assertSee('AALE-TEST-SOLD');

        Livewire::test(OrderShow::class, ['order' => $sold])
            ->call('increaseItemQty', $sold->items()->first()->id)
            ->assertHasNoErrors();

        $this->assertSame(2, (int) $sold->items()->first()->fresh()->quantity);

        Livewire::test(OrderIndex::class)
            ->call('deleteOrder', $reserved->id)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('orders', ['id' => $reserved->id]);
        $this->assertSame(7, $inventory->availableQuantity($product->id));

        Livewire::test(OrderShow::class, ['order' => $sold->fresh()])
            ->call('deleteOrder')
            ->assertRedirect(route('admin.orders.index'));

        $this->assertDatabaseMissing('orders', ['id' => $sold->id]);
        $this->assertSame(10, $inventory->availableQuantity($product->id));
        $this->assertSame(10, (int) $inventory->getOrCreateStock($warehouse->id, $product->id)->quantity);
    }

    private function adminUser(): User
    {
        $this->seed(RolePermissionSeeder::class);
        $role = Role::query()->where('name', 'super_admin')->firstOrFail();
        $user = User::factory()->create([
            'mobile' => '09120000009',
            'status' => 'active',
        ]);
        $user->roles()->sync([$role->id]);

        return $user;
    }

    private function makeOrder(User $customer, Product $product, OrderStatus $status, PaymentStatus $paymentStatus, string $number): Order
    {
        $order = Order::query()->create([
            'order_number' => $number,
            'user_id' => $customer->id,
            'status' => $status,
            'payment_status' => $paymentStatus,
            'subtotal' => 100000,
            'discount_amount' => 0,
            'shipping_amount' => 0,
            'total_amount' => 100000,
            'currency' => 'IRR',
        ]);

        OrderItem::query()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_sku' => $product->sku,
            'quantity' => 1,
            'unit_price' => 100000,
            'discount_amount' => 0,
            'total_price' => 100000,
        ]);

        return $order->fresh(['items']);
    }
}
