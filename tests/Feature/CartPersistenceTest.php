<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Cart\Models\Cart;
use App\Modules\Cart\Models\CartItem;
use App\Modules\Cart\Services\CartService;
use App\Modules\Catalog\Models\Product;
use App\Modules\Identity\Services\AuthSessionService;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Inventory\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Tests\TestCase;

class CartPersistenceTest extends TestCase
{
    use RefreshDatabase;

    private function seedProductWithStock(int $qty = 10): Product
    {
        $this->seed(\Database\Seeders\WarehouseSeeder::class);

        $product = Product::query()->create([
            'name' => 'کالای تست سبد',
            'slug' => 'cart-product-'.Str::lower(Str::random(6)),
            'sku' => 'CART-'.Str::upper(Str::random(6)),
            'selling_price' => 100000,
            'status' => 'published',
            'stock_status' => 'in_stock',
            'published_at' => now(),
            'min_order_qty' => 1,
        ]);

        $warehouse = Warehouse::query()->firstOrFail();
        app(InventoryService::class)->stockIn(
            (int) $warehouse->id,
            (int) $product->id,
            $qty,
            null,
            'cart persistence test'
        );

        return $product;
    }

    public function test_logged_in_cart_survives_logout_and_relogin(): void
    {
        $user = User::factory()->create([
            'mobile' => '09123330001',
            'status' => 'active',
        ]);
        $product = $this->seedProductWithStock();

        $this->withSession([])->actingAs($user);

        $cartService = app(CartService::class);
        $cartService->addItem((int) $product->id, 2);

        $userCartId = Cart::query()->where('user_id', $user->id)->value('id');
        $this->assertNotNull($userCartId);
        $this->assertSame(2, (int) CartItem::query()->where('cart_id', $userCartId)->sum('quantity'));

        Auth::logout();
        session()->invalidate();
        session()->regenerateToken();
        $this->startSession();

        // Guest view must look empty, but the user cart row stays.
        $this->assertTrue($cartService->isEmpty());
        $this->assertSame(2, (int) CartItem::query()->where('cart_id', $userCartId)->sum('quantity'));

        app(AuthSessionService::class)->loginUser($user->fresh(), 'password');

        $restored = $cartService->getOrCreateForUser($user->fresh());
        $this->assertSame((int) $userCartId, (int) $restored->id);
        $this->assertSame(2, $cartService->count($restored));
    }

    public function test_guest_cart_merges_into_user_cart_on_login(): void
    {
        $user = User::factory()->create([
            'mobile' => '09123330002',
            'status' => 'active',
        ]);
        $product = $this->seedProductWithStock();

        $this->withSession([]);

        $cartService = app(CartService::class);
        $guestCart = $cartService->resolveCart();
        $this->assertNull($guestCart->user_id);

        $cartService->addItem((int) $product->id, 3, null, $guestCart);
        $guestSessionId = (string) session()->getId();

        app(AuthSessionService::class)->loginUser($user, 'otp');

        $userCart = Cart::query()->where('user_id', $user->id)->first();
        $this->assertNotNull($userCart);
        $this->assertSame(3, (int) $userCart->items()->sum('quantity'));
        $this->assertFalse(
            Cart::query()->whereNull('user_id')->where('session_id', $guestSessionId)->exists()
        );
    }

    public function test_manual_clear_empties_items_but_keeps_user_cart_row(): void
    {
        $user = User::factory()->create([
            'mobile' => '09123330003',
            'status' => 'active',
        ]);
        $product = $this->seedProductWithStock();

        $this->withSession([])->actingAs($user);
        $cartService = app(CartService::class);
        $cartService->addItem((int) $product->id, 1);

        $cart = Cart::query()->where('user_id', $user->id)->firstOrFail();
        $cartService->empty($cart);

        $this->assertTrue($cart->items()->doesntExist());
        $this->assertTrue(Cart::query()->whereKey($cart->id)->where('user_id', $user->id)->exists());
    }
}
