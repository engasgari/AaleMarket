<?php

namespace App\Modules\Cart\Livewire;

use App\Modules\Cart\Livewire\Concerns\NotifiesCartBadge;
use App\Modules\Cart\Services\CartService;
use App\Modules\Inventory\Services\InventoryService;
use App\Modules\Orders\Services\OrderService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Throwable;

#[Layout('layouts.storefront')]
#[Title('سبد خرید | آله مارکت')]
class CartPage extends Component
{
    use NotifiesCartBadge;

    public function updateQuantity(int $cartItemId, $quantity, CartService $cart): void
    {
        $quantity = max(1, (int) $quantity);

        try {
            $cart->updateItem($cartItemId, $quantity);
            $this->notifyCartUpdated(openMiniCart: false);
            $this->dispatch('toast', message: 'سبد خرید به‌روزرسانی شد.', type: 'success');
        } catch (\Throwable $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'error');
        }
    }

    public function remove(int $cartItemId, CartService $cart): void
    {
        $cart->removeItem($cartItemId);
        $this->notifyCartUpdated(openMiniCart: false);
        $this->dispatch('toast', message: 'آیتم از سبد خرید حذف شد.', type: 'success');
    }

    public function clearCart(CartService $cart): void
    {
        $cart->empty();
        $this->notifyCartUpdated(openMiniCart: false);
        $this->dispatch('toast', message: 'سبد خرید خالی شد.', type: 'success');
    }

    public function render(CartService $cart, InventoryService $inventory, OrderService $orders)
    {
        if (Auth::check()) {
            try {
                $orders->syncDraftFromCart(Auth::user());
            } catch (Throwable) {
                // Draft sync must not break the cart page.
            }
        }

        $items = $cart->items();
        $stockErrors = $cart->validateStock();

        return view('livewire.cart.cart-page', [
            'items' => $items,
            'subtotal' => $cart->subtotal(),
            'stockErrors' => $stockErrors,
        ])->layout('layouts.storefront', [
            'title' => 'سبد خرید | آله مارکت',
            'metaDescription' => 'سبد خرید آله مارکت',
        ]);
    }
}
