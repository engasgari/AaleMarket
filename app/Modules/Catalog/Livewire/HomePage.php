<?php

namespace App\Modules\Catalog\Livewire;

use App\Modules\Cart\Livewire\Concerns\NotifiesCartBadge;
use App\Modules\Cart\Services\CartService;
use App\Modules\Catalog\Services\CatalogQueryService;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Throwable;

#[Layout('layouts.storefront')]
#[Title('آله مارکت')]
class HomePage extends Component
{
    use NotifiesCartBadge;

    public function syncCartQuantities(): void
    {
        // Re-render so "در سبد" counters next to Add buttons stay in sync.
    }

    public function quickAdd(int $productId, CartService $cart): void
    {
        try {
            $cart->addItem($productId, 1);
            $this->notifyCartUpdated(openMiniCart: true);
            $this->dispatch('toast', message: 'محصول به سبد خرید اضافه شد.', type: 'success');
        } catch (Throwable $e) {
            $message = $e instanceof ValidationException
                ? (collect($e->errors())->flatten()->first() ?: 'امکان افزودن به سبد وجود ندارد.')
                : ($e->getMessage() ?: 'امکان افزودن به سبد وجود ندارد.');
            $this->dispatch('toast', message: $message, type: 'error');
        }
    }

    public function render(CatalogQueryService $catalog, CartService $cart)
    {
        return view('livewire.catalog.home-page', [
            'bannerSlides' => $catalog->homeBannerSlides(3, 2),
            'featuredCategories' => $catalog->featuredParentCategories(8),
            'featuredProducts' => $catalog->featuredProducts(3),
            'newProducts' => $catalog->newProducts(8),
            'bestSellers' => $catalog->bestSellers(8),
            'cartQuantities' => $cart->quantitiesByProductId(),
        ])->layout('layouts.storefront', [
            'title' => 'آله مارکت',
            'metaDescription' => 'آله مارکت — فروشگاه آنلاین تجهیزات الکترونیکی، شبکه، دوربین مداربسته و اتوماسیون صنعتی',
        ]);
    }
}
