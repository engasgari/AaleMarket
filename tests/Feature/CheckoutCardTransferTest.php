<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Cart\Models\Cart;
use App\Modules\Cart\Models\CartItem;
use App\Modules\Catalog\Models\Product;
use App\Modules\Customers\Models\CustomerAddress;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Inventory\Services\InventoryService;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Enums\PaymentMethodType;
use App\Modules\Payments\Models\PaymentMethod;
use App\Modules\Shipping\Models\ShippingMethod;
use App\Modules\Shipping\Models\ShippingRate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class CheckoutCardTransferTest extends TestCase
{
    use RefreshDatabase;

    private function prepareCheckoutContext(User $user): array
    {
        $this->seed(\Database\Seeders\PaymentMethodSeeder::class);
        $this->seed(\Database\Seeders\WarehouseSeeder::class);

        $address = CustomerAddress::query()->create([
            'user_id' => $user->id,
            'title' => 'منزل',
            'recipient_name' => 'علی',
            'recipient_mobile' => $user->mobile,
            'province' => 'تهران',
            'city' => 'تهران',
            'postal_code' => '1234567890',
            'address' => 'خیابان تست',
            'is_default' => true,
        ]);

        $shipping = ShippingMethod::query()->create([
            'name' => 'پست',
            'code' => 'post-'.Str::lower(Str::random(4)),
            'is_active' => true,
            'sort_order' => 1,
        ]);
        ShippingRate::query()->create([
            'shipping_method_id' => $shipping->id,
            'name' => 'عادی',
            'min_order_amount' => 0,
            'price' => 1000,
            'is_active' => true,
        ]);

        $product = Product::query()->create([
            'name' => 'محصول تست',
            'slug' => 'product-'.Str::lower(Str::random(6)),
            'sku' => 'SKU-'.Str::upper(Str::random(6)),
            'selling_price' => 50000,
            'status' => 'published',
            'stock_status' => 'in_stock',
            'published_at' => now(),
        ]);

        $warehouse = Warehouse::query()->firstOrFail();
        app(InventoryService::class)->stockIn(
            (int) $warehouse->id,
            (int) $product->id,
            20,
            null,
            'test stock'
        );

        $cart = Cart::query()->create(['user_id' => $user->id]);
        CartItem::query()->create([
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 50000,
        ]);

        $card = PaymentMethod::query()->where('type', PaymentMethodType::CardTransfer)->firstOrFail();

        return compact('address', 'shipping', 'product', 'card');
    }

    public function test_place_order_defers_payment_selection(): void
    {
        $user = User::factory()->create(['mobile' => '09123334455']);
        $this->actingAs($user);
        $ctx = $this->prepareCheckoutContext($user);

        Livewire::test(\App\Modules\Checkout\Livewire\CheckoutPage::class)
            ->set('step', 4)
            ->set('customerAddressId', $ctx['address']->id)
            ->set('shippingMethodId', $ctx['shipping']->id)
            ->call('placeOrder')
            ->assertHasNoErrors()
            ->assertRedirect();

        $this->assertDatabaseHas('orders', [
            'user_id' => $user->id,
            'status' => 'pending_payment',
            'payment_method_id' => null,
            'payment_method_type' => null,
        ]);
    }

    public function test_card_transfer_requires_payment_reference_on_pay_page(): void
    {
        $user = User::factory()->create(['mobile' => '09123334456']);
        $this->actingAs($user);
        $ctx = $this->prepareCheckoutContext($user);

        Livewire::test(\App\Modules\Checkout\Livewire\CheckoutPage::class)
            ->set('step', 4)
            ->set('customerAddressId', $ctx['address']->id)
            ->set('shippingMethodId', $ctx['shipping']->id)
            ->call('placeOrder')
            ->assertHasNoErrors();

        $order = Order::query()->where('user_id', $user->id)->where('status', 'pending_payment')->firstOrFail();

        Livewire::test(\App\Modules\Orders\Livewire\OrderPayPage::class, ['order' => $order])
            ->set('paymentMethodId', $ctx['card']->id)
            ->set('paymentReference', '')
            ->call('submit')
            ->assertHasErrors(['paymentReference'])
            ->assertDispatched('toast');
    }

    public function test_card_transfer_completes_from_pay_page(): void
    {
        $user = User::factory()->create(['mobile' => '09123334457']);
        $this->actingAs($user);
        $ctx = $this->prepareCheckoutContext($user);

        Livewire::test(\App\Modules\Checkout\Livewire\CheckoutPage::class)
            ->set('step', 4)
            ->set('customerAddressId', $ctx['address']->id)
            ->set('shippingMethodId', $ctx['shipping']->id)
            ->call('placeOrder')
            ->assertHasNoErrors();

        $order = Order::query()->where('user_id', $user->id)->where('status', 'pending_payment')->firstOrFail();

        Livewire::test(\App\Modules\Orders\Livewire\OrderPayPage::class, ['order' => $order])
            ->set('paymentMethodId', $ctx['card']->id)
            ->set('paymentReference', '1234')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertRedirect();

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'payment_method_type' => 'card_transfer',
            'payment_reference' => '1234',
            'status' => 'payment_review',
        ]);
    }
}
