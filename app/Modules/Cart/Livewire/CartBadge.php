<?php

namespace App\Modules\Cart\Livewire;

use App\Modules\Cart\Services\CartService;
use Livewire\Attributes\On;
use Livewire\Component;
use Throwable;

class CartBadge extends Component
{
    public int $count = 0;

    public function mount(CartService $cart): void
    {
        $this->count = $cart->count();
    }

    #[On('cart-updated')]
    public function refreshCart(CartService $cart): void
    {
        $previous = $this->count;
        $this->count = $cart->count();

        if ($this->count > $previous) {
            $this->dispatch('open-mini-cart');
        }
    }

    public function updateQty(int $cartItemId, $quantity, CartService $cart): void
    {
        try {
            $cart->updateItem($cartItemId, max(0, (int) $quantity));
            $this->count = $cart->count();
            $this->dispatch('cart-updated');
        } catch (Throwable $e) {
            $this->dispatch('toast', message: $e->getMessage() ?: 'به‌روزرسانی سبد ممکن نیست.', type: 'error');
        }
    }

    public function remove(int $cartItemId, CartService $cart): void
    {
        $cart->removeItem($cartItemId);
        $this->count = $cart->count();
        $this->dispatch('cart-updated');
    }

    public function proceedToCheckout()
    {
        if ($this->count <= 0) {
            return null;
        }

        $this->dispatch('close-mini-cart');

        return $this->redirect(route('checkout'), navigate: true);
    }

    public static function hidesSideDock(?string $routeName = null): bool
    {
        $routeName ??= request()->route()?->getName();

        if ($routeName === null) {
            return false;
        }

        return in_array($routeName, [
            'checkout',
            'account.orders.show',
            'payments.zarinpal.callback',
        ], true);
    }

    public function render(CartService $cart)
    {
        return view('livewire.cart.cart-badge', [
            'items' => $cart->items(),
            'subtotal' => $cart->subtotal(),
            'hideSideDock' => static::hidesSideDock(),
            'currencyLabel' => config('aale.currency_label', 'ریال'),
        ]);
    }
}
