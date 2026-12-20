<?php

namespace App\Modules\Catalog\Livewire;

use App\Modules\Catalog\Services\ProductCompareService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.storefront')]
class ProductComparePage extends Component
{
    public function remove(int $productId, ProductCompareService $compare): void
    {
        $compare->remove($productId);
        $this->dispatch('toast', message: 'از مقایسه حذف شد.', type: 'success');
    }

    public function clear(ProductCompareService $compare): void
    {
        $compare->clear();
        $this->dispatch('toast', message: 'لیست مقایسه خالی شد.', type: 'success');
    }

    public function render(ProductCompareService $compare)
    {
        $products = $compare->products();

        $attributeNames = $products
            ->flatMap(fn ($p) => $p->productAttributes->map(fn ($pa) => $pa->attribute?->name))
            ->filter()
            ->unique()
            ->values();

        return view('livewire.catalog.product-compare', [
            'products' => $products,
            'attributeNames' => $attributeNames,
        ])->layout('layouts.storefront', [
            'title' => 'مقایسه کالا | آله مارکت',
            'metaDescription' => 'مقایسه مشخصات و قیمت کالاهای انتخاب‌شده',
        ]);
    }
}
