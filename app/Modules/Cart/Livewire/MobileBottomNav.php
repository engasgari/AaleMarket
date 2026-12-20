<?php

namespace App\Modules\Cart\Livewire;

use App\Modules\Cart\Services\CartService;
use Livewire\Attributes\On;
use Livewire\Component;

class MobileBottomNav extends Component
{
    public int $count = 0;

    public function mount(CartService $cart): void
    {
        $this->count = $cart->count();
    }

    #[On('cart-updated')]
    public function refreshCart(CartService $cart): void
    {
        $this->count = $cart->count();
    }

    public function render(CartService $cart)
    {
        $this->count = $cart->count();
        $route = request()->route()?->getName() ?? '';

        return view('livewire.cart.mobile-bottom-nav', [
            'count' => $this->count,
            'active' => $this->resolveActiveTab($route),
            'accountUrl' => auth()->check() ? route('account.index') : route('login'),
            'accountLabel' => auth()->check() ? 'حساب' : 'ورود',
            'hidden' => $this->shouldHide($route),
        ]);
    }

    private function resolveActiveTab(string $route): string
    {
        return match (true) {
            $route === 'home' => 'home',
            str_starts_with($route, 'categories') => 'categories',
            str_starts_with($route, 'cart') => 'cart',
            str_starts_with($route, 'account') || in_array($route, ['login', 'register'], true) => 'account',
            default => '',
        };
    }

    private function shouldHide(string $route): bool
    {
        return in_array($route, [
            'checkout',
            'payments.zarinpal.callback',
        ], true);
    }
}
