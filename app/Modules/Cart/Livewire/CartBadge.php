<?php

namespace App\Modules\Cart\Livewire;

use App\Modules\Cart\Services\CartService;
use Livewire\Attributes\On;
use Livewire\Component;
use Throwable;

class CartBadge extends Component
{
    public int $count = 0;

    /** Frozen at mount so Livewire AJAX updates don't lose the page route context. */
    public bool $hideSideDock = false;

    public function mount(CartService $cart, bool $hideSideDock = false): void
    {
        $this->count = $cart->count();
        // Explicit layout param wins; still detect for direct embeds / Livewire updates.
        $this->hideSideDock = $hideSideDock || static::shouldHideSideDock();
    }

    protected function getListeners(): array
    {
        return [
            'cart-updated' => 'refreshCart',
        ];
    }

    #[On('cart-updated')]
    public function refreshCart(CartService $cart): void
    {
        $previous = $this->count;
        $this->count = $cart->count();

        if ($this->hideSideDock) {
            return;
        }

        if ($this->count > $previous) {
            $this->dispatch('open-mini-cart');
            $this->js('window.dispatchEvent(new CustomEvent("open-mini-cart"))');
        }
    }

    public function updateQty(int $cartItemId, $quantity, CartService $cart): void
    {
        try {
            $cart->updateItem($cartItemId, max(0, (int) $quantity));
            $this->count = $cart->count();
            $this->syncPageCartCounters();
        } catch (Throwable $e) {
            $this->dispatch('toast', message: $e->getMessage() ?: 'به‌روزرسانی سبد ممکن نیست.', type: 'error');
        }
    }

    public function remove(int $cartItemId, CartService $cart): void
    {
        $cart->removeItem($cartItemId);
        $this->count = $cart->count();
        $this->syncPageCartCounters();
    }

    public function proceedToCheckout()
    {
        if ($this->count <= 0) {
            return null;
        }

        $this->js('window.dispatchEvent(new CustomEvent("close-mini-cart"))');

        // Full page load avoids Livewire navigate edge-cases on checkout layout.
        return $this->redirect(route('checkout'), navigate: false);
    }

    /**
     * Hide floating mini-cart on cart page / checkout / payment.
     * Prefer named route — request()->is('cart') is unreliable via nginx/php-fpm here.
     * On Livewire AJAX (path livewire/update), fall back to Referer path.
     */
    public static function shouldHideSideDock(?string $routeName = null): bool
    {
        $request = request();
        $routeName ??= $request->route()?->getName();

        if ($routeName === 'cart.index'
            || $routeName === 'checkout'
            || $routeName === 'payments.zarinpal.callback'
            || ($routeName !== null && str_starts_with($routeName, 'payments.'))
        ) {
            return true;
        }

        if ($request->is('cart', 'checkout', 'payments/*')) {
            return true;
        }

        $referer = $request->headers->get('referer');
        if ($referer) {
            $path = trim((string) parse_url($referer, PHP_URL_PATH), '/');
            if ($path === 'cart' || $path === 'checkout' || str_starts_with($path, 'payments/')) {
                return true;
            }
        }

        return false;
    }

    /** @deprecated use shouldHideSideDock */
    public static function hidesSideDock(?string $routeName = null): bool
    {
        return static::shouldHideSideDock($routeName);
    }

    public function render(CartService $cart)
    {
        $items = $cart->items();
        // Always re-sync from DB so login/logout + wire:navigate never leave a stale badge.
        $this->count = (int) $items->sum('quantity');

        return view('livewire.cart.cart-badge', [
            'items' => $items,
            'subtotal' => $cart->subtotal(),
            'hideSideDock' => $this->hideSideDock,
            'currencyLabel' => config('aale.currency_label', 'ریال'),
        ]);
    }

    private function syncPageCartCounters(): void
    {
        // Badge already updated; refresh "در سبد" counters on the current page.
        $this->js(<<<'JS'
            queueMicrotask(() => {
                if (window.AaleCart?.sync) {
                    window.AaleCart.sync({ open: false, skipBadge: true });
                }
            });
        JS);
    }
}
