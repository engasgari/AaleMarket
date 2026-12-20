<div class="container-store py-10">
    <div class="mb-8">
        <h1 class="text-2xl font-semibold text-ink">محصولات</h1>
        <p class="mt-1 text-sm text-ink-muted">جستجو، فیلتر و مشاهده محصولات آله مارکت</p>
    </div>

    @include('livewire.catalog.partials.flash')

    <div class="grid gap-8 lg:grid-cols-[240px_minmax(0,1fr)]">
        <aside>
            @include('livewire.catalog.partials.product-filters', [
                'brands' => $brands,
                'filterableAttributes' => $filterableAttributes,
            ])
        </aside>
        <div>
            @include('livewire.catalog.partials.product-grid', [
                'products' => $products,
                'quickAdd' => true,
                'cartQuantities' => $cartQuantities,
            ])
        </div>
    </div>
</div>
