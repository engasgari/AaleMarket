<?php

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Models\Attribute;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Product;
use App\Modules\Categories\Models\Category;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

class CatalogQueryService
{
    public function publishedQuery(): Builder
    {
        return Product::query()
            ->where('status', 'published')
            ->where(function (Builder $query): void {
                $query->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            });
    }

    /**
     * @param  array{search?: ?string, category_id?: ?int, brand_id?: ?int, sort?: string, attributes?: array<int|string, int|string|null>}  $filters
     */
    public function applyFilters(Builder $query, array $filters): Builder
    {
        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $like = '%'.addcslashes($search, '%_\\').'%';
            $query->where(function (Builder $q) use ($like): void {
                $q->where('name', 'like', $like)
                    ->orWhere('sku', 'like', $like)
                    ->orWhere('product_code', 'like', $like);
            });
        }

        $categoryId = $filters['category_id'] ?? null;
        if ($categoryId) {
            $query->whereHas('categories', fn (Builder $q) => $q->where('categories.id', (int) $categoryId));
        }

        $brandId = $filters['brand_id'] ?? null;
        if ($brandId) {
            $query->where('brand_id', (int) $brandId);
        }

        $attributeFilters = $filters['attributes'] ?? [];
        if (is_array($attributeFilters)) {
            foreach ($attributeFilters as $attributeId => $valueId) {
                $attributeId = (int) $attributeId;
                $valueId = (int) $valueId;
                if ($attributeId <= 0 || $valueId <= 0) {
                    continue;
                }

                $query->whereHas('productAttributes', function (Builder $q) use ($attributeId, $valueId): void {
                    $q->where('attribute_id', $attributeId)
                        ->where('attribute_value_id', $valueId);
                });
            }
        }

        $this->applySort($query, (string) ($filters['sort'] ?? 'newest'));

        return $query;
    }

    /**
     * @param  array{search?: ?string, category_id?: ?int, brand_id?: ?int, sort?: string, attributes?: array<int|string, int|string|null>}  $filters
     */
    public function paginatePublished(array $filters = [], int $perPage = 12): LengthAwarePaginator
    {
        $query = $this->publishedQuery()
            ->with(['brand', 'images' => fn ($q) => $q->orderBy('sort_order')->limit(1)]);

        $this->applyFilters($query, $filters);

        return $query->paginate($perPage);
    }

    public function featuredProducts(int $limit = 8): Collection
    {
        $preferredSlugs = [
            'priz-houshmand',
            'ghalade-houshmand',
            'ups-houshmand',
        ];

        $products = $this->publishedQuery()
            ->where('is_featured', true)
            ->with(['brand', 'images' => fn ($q) => $q->orderBy('sort_order')->limit(1)])
            ->orderByDesc('created_at')
            ->limit(max($limit, count($preferredSlugs)))
            ->get();

        return $products
            ->sortBy(function ($product) use ($preferredSlugs) {
                $index = array_search($product->slug, $preferredSlugs, true);

                return $index === false ? 1000 + $product->id : $index;
            })
            ->take($limit)
            ->values();
    }

    public function newProducts(int $limit = 8): Collection
    {
        return $this->publishedQuery()
            ->with(['brand', 'images' => fn ($q) => $q->orderBy('sort_order')->limit(1)])
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get();
    }

    public function bestSellers(int $limit = 8): Collection
    {
        return $this->publishedQuery()
            ->with(['brand', 'images' => fn ($q) => $q->orderBy('sort_order')->limit(1)])
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get();
    }

    /**
     * Homepage banner slides built from featured products and parent categories.
     *
     * @return list<array{
     *     type: string,
     *     eyebrow: string,
     *     title: string,
     *     subtitle: string,
     *     cta: string,
     *     url: string,
     *     image: ?string,
     *     price_label: ?string,
     *     theme: array{from: string, to: string, accent: string, soft: string, pattern: string, badge: string}
     * }>
     */
    public function homeBannerSlides(int $productLimit = 3, int $categoryLimit = 2): array
    {
        $slides = [];
        $currency = (string) config('aale.currency_label', 'ریال');
        $themeIndex = 0;

        foreach ($this->featuredProducts($productLimit) as $product) {
            $slides[] = [
                'type' => 'product',
                'eyebrow' => 'پیشنهاد ویژه',
                'title' => (string) $product->name,
                'subtitle' => (string) ($product->short_description ?: 'تجهیزات هوشمند برای خانه و کسب‌وکار'),
                'cta' => 'خرید این محصول',
                'url' => route('products.show', $product),
                'image' => $product->mainImageUrl(),
                'price_label' => number_format($product->finalPrice()).' '.$currency,
                'theme' => $this->bannerThemeForProduct($product, $themeIndex),
            ];
            $themeIndex++;
        }

        foreach ($this->featuredParentCategories($categoryLimit) as $category) {
            $sample = $category->products->first();
            $slides[] = [
                'type' => 'category',
                'eyebrow' => 'کاوش دسته‌بندی',
                'title' => (string) $category->name,
                'subtitle' => 'مجموعه‌ای از محصولات منتخب این دسته را همین حالا ببینید',
                'cta' => 'ورود به دسته',
                'url' => route('categories.show', $category),
                'image' => $sample?->mainImageUrl() ?: asset('images/banners/home-hero-smart.jpg'),
                'price_label' => null,
                'theme' => $this->bannerThemeForCategory($category, $themeIndex),
            ];
            $themeIndex++;
        }

        if ($slides === []) {
            $slides[] = [
                'type' => 'promo',
                'eyebrow' => 'آله مارکت',
                'title' => 'آینده‌ی هوشمند شما',
                'subtitle' => 'تجهیزات هوشمند برای خانه و کسب‌وکار؛ کنترل، امنیت و پایداری.',
                'cta' => 'مشاهده محصولات',
                'url' => route('products.index'),
                'image' => asset('images/banners/home-hero-smart.jpg'),
                'price_label' => null,
                'theme' => $this->bannerThemePalette()[0],
            ];
        }

        return $slides;
    }

    /**
     * @return list<array{from: string, to: string, accent: string, soft: string, pattern: string, badge: string}>
     */
    private function bannerThemePalette(): array
    {
        return [
            [
                'from' => '#0F1C33',
                'to' => '#1F4E79',
                'accent' => '#7DD3FC',
                'soft' => 'rgba(125, 211, 252, 0.18)',
                'pattern' => 'grid',
                'badge' => 'هوشمند',
            ],
            [
                'from' => '#102A27',
                'to' => '#0F766E',
                'accent' => '#5EEAD4',
                'soft' => 'rgba(94, 234, 212, 0.18)',
                'pattern' => 'dots',
                'badge' => 'منتخب',
            ],
            [
                'from' => '#2A210F',
                'to' => '#B45309',
                'accent' => '#FCD34D',
                'soft' => 'rgba(252, 211, 77, 0.18)',
                'pattern' => 'waves',
                'badge' => 'پرفروش',
            ],
            [
                'from' => '#111827',
                'to' => '#1E3A5F',
                'accent' => '#93C5FD',
                'soft' => 'rgba(147, 197, 253, 0.16)',
                'pattern' => 'diagonal',
                'badge' => 'شبکه',
            ],
            [
                'from' => '#1C1917',
                'to' => '#7F1D1D',
                'accent' => '#FCA5A5',
                'soft' => 'rgba(252, 165, 165, 0.16)',
                'pattern' => 'rings',
                'badge' => 'امنیت',
            ],
        ];
    }

    /**
     * @return array{from: string, to: string, accent: string, soft: string, pattern: string, badge: string}
     */
    private function bannerThemeForProduct(Product $product, int $index): array
    {
        $palette = $this->bannerThemePalette();
        $haystack = mb_strtolower($product->slug.' '.$product->name);

        if (str_contains($haystack, 'priz') || str_contains($haystack, 'پریز')) {
            return $palette[0];
        }
        if (str_contains($haystack, 'ghalade') || str_contains($haystack, 'قلاده')) {
            return $palette[1];
        }
        if (str_contains($haystack, 'ups')) {
            return $palette[2];
        }
        if (str_contains($haystack, 'switch') || str_contains($haystack, 'شبکه') || str_contains($haystack, 'router')) {
            return $palette[3];
        }
        if (str_contains($haystack, 'cctv') || str_contains($haystack, 'دوربین')) {
            return $palette[4];
        }

        return $palette[$index % count($palette)];
    }

    /**
     * @return array{from: string, to: string, accent: string, soft: string, pattern: string, badge: string}
     */
    private function bannerThemeForCategory(Category $category, int $index): array
    {
        $palette = $this->bannerThemePalette();
        $haystack = mb_strtolower($category->slug.' '.$category->name);

        if (str_contains($haystack, 'houshmand') || str_contains($haystack, 'هوشمند')) {
            return $palette[0];
        }
        if (str_contains($haystack, 'shabake') || str_contains($haystack, 'شبکه')) {
            return $palette[3];
        }
        if (str_contains($haystack, 'cctv') || str_contains($haystack, 'دوربین')) {
            return $palette[4];
        }

        return $palette[$index % count($palette)];
    }

    public function featuredParentCategories(int $limit = 8): Collection
    {
        $categories = Category::query()
            ->where('is_active', true)
            ->whereNull('parent_id')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->limit($limit)
            ->get();

        // Fallback image when the category has no uploaded one (eager limit() is not per-parent).
        $categories->each(function (Category $category): void {
            if ($category->imageUrl()) {
                $category->setRelation('products', new Collection);

                return;
            }

            $sample = $category->products()
                ->where('status', 'published')
                ->where(function (Builder $query): void {
                    $query->whereNull('published_at')
                        ->orWhere('published_at', '<=', now());
                })
                ->whereNotNull('main_image_path')
                ->orderByDesc('is_featured')
                ->orderByDesc('created_at')
                ->first();

            $category->setRelation('products', new Collection($sample ? [$sample] : []));
        });

        return $categories;
    }

    /**
     * Active parent categories (with children + sample products) for the storefront header menu.
     */
    public function navCategories(int $limit = 16, int $productLimit = 6): Collection
    {
        $cacheKey = "catalog.nav_categories.{$limit}.{$productLimit}";

        return Cache::remember($cacheKey, now()->addMinutes(10), function () use ($limit, $productLimit) {
            $categories = Category::query()
                ->where('is_active', true)
                ->whereNull('parent_id')
                ->with(['children' => fn ($q) => $q
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->orderBy('name')])
                ->orderBy('sort_order')
                ->orderBy('name')
                ->limit($limit)
                ->get(['id', 'name', 'slug', 'image_path', 'parent_id', 'sort_order']);

            $categories->each(function (Category $category) use ($productLimit): void {
                $products = $category->products()
                    ->where('status', 'published')
                    ->where(function (Builder $query): void {
                        $query->whereNull('published_at')
                            ->orWhere('published_at', '<=', now());
                    })
                    ->orderByDesc('is_featured')
                    ->orderByDesc('created_at')
                    ->limit($productLimit)
                    ->get(['products.id', 'products.name', 'products.slug', 'products.main_image_path', 'products.selling_price', 'products.discount_price']);

                $category->setRelation('products', $products);
            });

            return $categories;
        });
    }

    public function activeBrandsForFilter(): Collection
    {
        return Brand::query()
            ->where('is_active', true)
            ->whereHas('products', fn (Builder $q) => $q->where('status', 'published'))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);
    }

    /**
     * Filterable select attributes that currently appear on published products.
     */
    public function filterableAttributesForFilter(?int $categoryId = null): Collection
    {
        return Attribute::query()
            ->where('is_filterable', true)
            ->where('type', 'select')
            ->whereHas('productAttributes', function (Builder $q) use ($categoryId): void {
                $q->whereHas('product', function (Builder $productQuery) use ($categoryId): void {
                    $productQuery->where('status', 'published')
                        ->where(function (Builder $published) {
                            $published->whereNull('published_at')
                                ->orWhere('published_at', '<=', now());
                        });

                    if ($categoryId) {
                        $productQuery->whereHas('categories', fn (Builder $c) => $c->where('categories.id', $categoryId));
                    }
                });
            })
            ->with(['values' => function ($q) use ($categoryId): void {
                $q->whereHas('productAttributes', function (Builder $paq) use ($categoryId): void {
                    $paq->whereHas('product', function (Builder $productQuery) use ($categoryId): void {
                        $productQuery->where('status', 'published')
                            ->where(function (Builder $published) {
                                $published->whereNull('published_at')
                                    ->orWhere('published_at', '<=', now());
                            });

                        if ($categoryId) {
                            $productQuery->whereHas('categories', fn (Builder $c) => $c->where('categories.id', $categoryId));
                        }
                    });
                });
            }])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    /**
     * @param  list<int>  $excludeProductIds
     */
    public function searchSuggestions(string $term, int $limit = 6, array $excludeProductIds = [], bool $publishedOnly = true): Collection
    {
        $term = trim($term);
        if (mb_strlen($term) < 2) {
            return new Collection;
        }

        $like = '%'.addcslashes($term, '%_\\').'%';
        $excludeProductIds = array_values(array_unique(array_filter(array_map('intval', $excludeProductIds))));

        $query = $publishedOnly
            ? $this->publishedQuery()
            : Product::query();

        $query->where(function (Builder $q) use ($like): void {
            $q->where('name', 'like', $like)
                ->orWhere('sku', 'like', $like)
                ->orWhere('product_code', 'like', $like);
        });

        if ($excludeProductIds !== []) {
            $query->whereNotIn('id', $excludeProductIds);
        }

        return $query
            ->orderByDesc('is_featured')
            ->orderBy('name')
            ->limit($limit)
            ->get(['id', 'name', 'slug', 'sku', 'main_image_path', 'selling_price', 'discount_price', 'purchase_price']);
    }

    public function productsInCategory(Category $category, array $filters = [], int $perPage = 12): LengthAwarePaginator
    {
        $filters['category_id'] = $category->id;

        return $this->paginatePublished($filters, $perPage);
    }

    private function applySort(Builder $query, string $sort): void
    {
        match ($sort) {
            'price_asc' => $query->orderByRaw('COALESCE(discount_price, selling_price) ASC'),
            'price_desc' => $query->orderByRaw('COALESCE(discount_price, selling_price) DESC'),
            'featured' => $query->orderByDesc('is_featured')->orderByDesc('created_at'),
            default => $query->orderByDesc('created_at'),
        };
    }
}