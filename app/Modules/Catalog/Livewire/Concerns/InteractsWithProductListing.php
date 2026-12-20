<?php

namespace App\Modules\Catalog\Livewire\Concerns;

use App\Modules\Cart\Livewire\Concerns\NotifiesCartBadge;
use App\Modules\Cart\Services\CartService;
use App\Modules\Catalog\Services\CatalogQueryService;
use Livewire\WithPagination;

trait InteractsWithProductListing
{
    use NotifiesCartBadge;
    use WithPagination;

    protected string $paginationTheme = 'tailwind';

    public function syncCartQuantities(): void
    {
        // Re-render listing so quantities beside Add stay in sync with the side cart.
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedCategoryId(): void
    {
        $this->resetPage();
    }

    public function updatedBrandId(): void
    {
        $this->resetPage();
    }

    public function updatedSort(): void
    {
        $this->resetPage();
    }

    public function updatedAttrFilters(): void
    {
        $this->resetPage();
    }

    public function clearAttrFilter(int|string $attributeId): void
    {
        unset($this->attrFilters[$attributeId]);
        $this->attrFilters = array_filter(
            $this->attrFilters,
            fn ($value) => $value !== null && $value !== ''
        );
        $this->resetPage();
    }

    public function quickAdd(int $productId, CartService $cart): void
    {
        try {
            $cart->addItem($productId, 1);
            $this->notifyCartUpdated(openMiniCart: true);
            $this->dispatch('toast', message: 'محصول به سبد خرید اضافه شد.', type: 'success');
        } catch (\Throwable $e) {
            $this->dispatch('toast', message: $e->getMessage() ?: 'امکان افزودن به سبد وجود ندارد.', type: 'error');
        }
    }

    /** @return array<int, int> */
    protected function cartQuantities(CartService $cart): array
    {
        return $cart->quantitiesByProductId();
    }

    protected function listingFilters(): array
    {
        $attributes = [];
        foreach ($this->attrFilters as $attributeId => $valueId) {
            if ($valueId === null || $valueId === '') {
                continue;
            }
            $attributes[(int) $attributeId] = (int) $valueId;
        }

        return [
            'search' => $this->search,
            'category_id' => $this->categoryId,
            'brand_id' => $this->brandId,
            'sort' => $this->sort,
            'attributes' => $attributes,
        ];
    }

    protected function paginatedProducts(CatalogQueryService $catalog)
    {
        return $catalog->paginatePublished($this->listingFilters(), 12);
    }
}