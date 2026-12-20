<?php

namespace App\Modules\Catalog\Livewire;

use App\Modules\Cart\Livewire\Concerns\NotifiesCartBadge;
use App\Modules\Cart\Services\CartService;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductQuestion;
use App\Modules\Catalog\Models\ProductReview;
use App\Modules\Catalog\Services\ProductCompareService;
use App\Modules\Catalog\Services\ProductRecommendationService;
use App\Modules\Inventory\Services\InventoryService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Throwable;

#[Layout('layouts.storefront')]
class ProductShow extends Component
{
    use NotifiesCartBadge;

    public Product $product;

    public ?int $variantId = null;

    public int $quantity = 1;

    public int $cartQty = 0;

    public int $galleryIndex = 0;

    public string $activeTab = 'description';

    public int $reviewRating = 5;

    public string $reviewTitle = '';

    public string $reviewBody = '';

    public string $reviewAuthor = '';

    public string $questionText = '';

    public string $questionAuthor = '';

    /** @var list<int> */
    public array $buyTogetherIds = [];

    public function mount(
        Product $product,
        InventoryService $inventory,
        ProductRecommendationService $recommendations,
        CartService $cart,
    ): void {
        if (! $product->isPublished()) {
            abort(404);
        }

        $this->product = $product->load([
            'brand',
            'images',
            'categories',
            'tags',
            'variants' => fn ($q) => $q->where('is_active', true),
            'productAttributes.attribute',
            'productAttributes.attributeValue',
            'approvedReviews',
            'approvedQuestions',
        ]);

        $this->quantity = max(1, (int) $product->min_order_qty);
        $this->reviewAuthor = (string) (Auth::user()?->name ?? '');
        $this->questionAuthor = (string) (Auth::user()?->name ?? '');
        $this->cartQty = $cart->quantityForProduct((int) $this->product->id);

        $activeVariants = $this->product->variants->where('is_active', true);
        if ($activeVariants->isNotEmpty()) {
            $this->variantId = (int) $activeVariants->first()->id;
        }

        $alsoBought = $recommendations->frequentlyBoughtTogether($this->product, 3);
        $this->buyTogetherIds = $alsoBought->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    public function syncCartQuantities(CartService $cart): void
    {
        $this->cartQty = $cart->quantityForProduct((int) $this->product->id);
    }

    public function updatedVariantId(InventoryService $inventory): void
    {
        $this->syncQuantityToStock($inventory);
    }

    public function setGalleryIndex(int $index): void
    {
        $this->galleryIndex = max(0, $index);
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['description', 'specs', 'reviews', 'questions'], true)) {
            $this->activeTab = $tab;
        }
    }

    public function addToCart(CartService $cart): void
    {
        $this->validate([
            'quantity' => ['required', 'integer', 'min:1'],
        ], [
            'quantity.min' => 'حداقل تعداد ۱ است.',
        ]);

        try {
            $cart->addItem((int) $this->product->id, $this->quantity, $this->variantId);
            $this->cartQty = $cart->quantityForProduct((int) $this->product->id);
            $this->notifyCartUpdated();
            $this->dispatch('toast', message: 'محصول به سبد خرید اضافه شد.', type: 'success');
        } catch (Throwable $e) {
            $this->dispatch('toast', message: $this->cartErrorMessage($e), type: 'error');
        }
    }

    public function quickAdd(int $productId, CartService $cart): void
    {
        try {
            $cart->addItem($productId, 1);
            if ($productId === (int) $this->product->id) {
                $this->cartQty = $cart->quantityForProduct((int) $this->product->id);
            }
            $this->notifyCartUpdated();
            $this->dispatch('toast', message: 'محصول به سبد خرید اضافه شد.', type: 'success');
        } catch (Throwable $e) {
            $this->dispatch('toast', message: $this->cartErrorMessage($e), type: 'error');
        }
    }

    public function addBuyTogether(CartService $cart): void
    {
        try {
            $cart->addItem((int) $this->product->id, 1, $this->variantId);
            foreach ($this->buyTogetherIds as $id) {
                $cart->addItem((int) $id, 1, null);
            }
            $this->cartQty = $cart->quantityForProduct((int) $this->product->id);
            $this->notifyCartUpdated();
            $this->dispatch('toast', message: 'کالاها به سبد خرید اضافه شدند.', type: 'success');
        } catch (Throwable $e) {
            $this->dispatch('toast', message: $this->cartErrorMessage($e), type: 'error');
        }
    }

    public function toggleBuyTogether(int $productId): void
    {
        if (in_array($productId, $this->buyTogetherIds, true)) {
            $this->buyTogetherIds = array_values(array_filter(
                $this->buyTogetherIds,
                fn ($id) => $id !== $productId
            ));

            return;
        }

        $this->buyTogetherIds[] = $productId;
    }

    public function toggleCompare(ProductCompareService $compare): void
    {
        try {
            $result = $compare->toggle((int) $this->product->id);
            $message = $result === 'added'
                ? 'به لیست مقایسه اضافه شد.'
                : 'از لیست مقایسه حذف شد.';
            $this->dispatch('toast', message: $message, type: 'success');
        } catch (\Throwable $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'error');
        }
    }

    public function submitReview(): void
    {
        $this->validate([
            'reviewRating' => ['required', 'integer', 'min:1', 'max:5'],
            'reviewBody' => ['required', 'string', 'min:10', 'max:2000'],
            'reviewTitle' => ['nullable', 'string', 'max:120'],
            'reviewAuthor' => ['required', 'string', 'min:2', 'max:80'],
        ], [
            'reviewBody.required' => 'متن نظر را بنویسید.',
            'reviewBody.min' => 'نظر حداقل ۱۰ کاراکتر باشد.',
            'reviewAuthor.required' => 'نام را وارد کنید.',
        ]);

        ProductReview::query()->create([
            'product_id' => $this->product->id,
            'user_id' => Auth::id(),
            'author_name' => $this->reviewAuthor,
            'rating' => $this->reviewRating,
            'title' => $this->reviewTitle ?: null,
            'body' => $this->reviewBody,
            'is_approved' => true,
        ]);

        $this->reset(['reviewTitle', 'reviewBody', 'reviewRating']);
        $this->reviewRating = 5;
        $this->product->load('approvedReviews');
        $this->activeTab = 'reviews';
        $this->dispatch('toast', message: 'نظر شما ثبت شد.', type: 'success');
    }

    public function submitQuestion(): void
    {
        $this->validate([
            'questionText' => ['required', 'string', 'min:8', 'max:1000'],
            'questionAuthor' => ['required', 'string', 'min:2', 'max:80'],
        ], [
            'questionText.required' => 'سؤال را بنویسید.',
            'questionAuthor.required' => 'نام را وارد کنید.',
        ]);

        ProductQuestion::query()->create([
            'product_id' => $this->product->id,
            'user_id' => Auth::id(),
            'author_name' => $this->questionAuthor,
            'question' => $this->questionText,
            'answer' => null,
            'is_approved' => true,
        ]);

        $this->reset('questionText');
        $this->product->load('approvedQuestions');
        $this->activeTab = 'questions';
        $this->dispatch('toast', message: 'پرسش شما ثبت شد.', type: 'success');
    }

    public function getDisplayPriceProperty(): int
    {
        if ($this->variantId) {
            $variant = $this->product->variants->firstWhere('id', $this->variantId);
            if ($variant) {
                return $variant->finalPrice();
            }
        }

        return $this->product->finalPrice();
    }

    public function getListPriceProperty(): int
    {
        if ($this->variantId) {
            $variant = $this->product->variants->firstWhere('id', $this->variantId);
            if ($variant && $variant->discount_price !== null) {
                return (int) $variant->selling_price;
            }
        }

        if ($this->product->hasDiscount()) {
            return (int) $this->product->selling_price;
        }

        return $this->displayPrice;
    }

    public function getDiscountPercentProperty(): ?int
    {
        if ($this->listPrice <= $this->displayPrice) {
            return null;
        }

        return (int) round((($this->listPrice - $this->displayPrice) / $this->listPrice) * 100);
    }

    public function render(
        InventoryService $inventory,
        ProductRecommendationService $recommendations,
        ProductCompareService $compare,
        CartService $cart,
    ) {
        $title = ($this->product->seo_title ?: $this->product->name).' | آله مارکت';
        $description = $this->product->seo_description
            ?: ($this->product->short_description ?: mb_substr(strip_tags((string) $this->product->description), 0, 160));

        $available = $inventory->availableQuantity((int) $this->product->id, $this->variantId);
        $gallery = $this->product->images->isNotEmpty()
            ? $this->product->images
            : collect();

        $avgRating = round((float) $this->product->approvedReviews->avg('rating'), 1);
        $reviewsCount = $this->product->approvedReviews->count();
        $ratingBuckets = collect(range(5, 1))->mapWithKeys(function ($star) {
            $count = $this->product->approvedReviews->where('rating', $star)->count();

            return [$star => $count];
        });

        $related = $recommendations->related($this->product, 8);
        $similar = $recommendations->similar($this->product, 8);
        $alsoBought = $recommendations->frequentlyBoughtTogether($this->product, 4);
        $smart = $recommendations->smart($this->product, 8);
        $cartQuantities = $cart->quantitiesByProductId();

        $specs = $this->product->productAttributes
            ->sortBy([
                fn ($pa) => (int) ($pa->sort_order ?? 0),
                fn ($pa) => (int) ($pa->attribute?->sort_order ?? 0),
                fn ($pa) => (int) $pa->id,
            ])
            ->map(fn ($pa) => [
                'name' => $pa->attribute?->name ?? 'ویژگی',
                'value' => $pa->attributeValue?->value ?? $pa->value_text,
            ])
            ->filter(fn ($row) => filled($row['value']))
            ->values();

        $buyTogetherTotal = $this->displayPrice + $alsoBought
            ->whereIn('id', $this->buyTogetherIds)
            ->sum(fn (Product $p) => $p->finalPrice());

        return view('livewire.catalog.product-show', [
            'available' => $available,
            'gallery' => $gallery,
            'avgRating' => $avgRating,
            'reviewsCount' => $reviewsCount,
            'ratingBuckets' => $ratingBuckets,
            'related' => $related,
            'similar' => $similar,
            'alsoBought' => $alsoBought,
            'smart' => $smart,
            'specs' => $specs,
            'inCompare' => $compare->contains((int) $this->product->id),
            'compareCount' => $compare->count(),
            'buyTogetherTotal' => $buyTogetherTotal,
            'cartQuantities' => $cartQuantities,
            'primaryCategory' => $this->product->categories->firstWhere('pivot.is_primary', true)
                ?? $this->product->categories->first(),
        ])->layout('layouts.storefront', [
            'title' => $title,
            'metaDescription' => $description,
        ]);
    }

    private function cartErrorMessage(Throwable $e): string
    {
        if ($e instanceof ValidationException) {
            $first = collect($e->errors())->flatten()->first();

            return is_string($first) && $first !== '' ? $first : 'امکان افزودن به سبد وجود ندارد.';
        }

        $message = trim((string) $e->getMessage());

        return $message !== '' ? $message : 'امکان افزودن به سبد وجود ندارد.';
    }

    private function syncQuantityToStock(InventoryService $inventory): void
    {
        $available = $inventory->availableQuantity((int) $this->product->id, $this->variantId);
        if ($available > 0 && $this->quantity > $available) {
            $this->quantity = $available;
        }
        $this->quantity = max((int) $this->product->min_order_qty, $this->quantity);
    }
}
