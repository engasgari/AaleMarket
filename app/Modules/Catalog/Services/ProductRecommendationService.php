<?php

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Models\Product;
use App\Modules\Orders\Models\OrderItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductRecommendationService
{
    /**
     * Explicit related products from catalog relations.
     */
    public function related(Product $product, int $limit = 8): Collection
    {
        $related = $product->relatedProducts()
            ->where('status', 'published')
            ->limit($limit)
            ->get();

        if ($related->isNotEmpty()) {
            return $related;
        }

        return $this->similar($product, $limit);
    }

    /**
     * Same category / brand similarity baseline.
     */
    public function similar(Product $product, int $limit = 8): Collection
    {
        $categoryIds = $product->categories()->pluck('categories.id');

        return Product::query()
            ->where('status', 'published')
            ->whereKeyNot($product->id)
            ->where(function ($q) use ($product, $categoryIds) {
                if ($categoryIds->isNotEmpty()) {
                    $q->whereHas('categories', fn ($c) => $c->whereIn('categories.id', $categoryIds));
                }
                if ($product->brand_id) {
                    $q->orWhere('brand_id', $product->brand_id);
                }
            })
            ->orderByDesc('is_featured')
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get();
    }

    /**
     * Products commonly purchased together in real orders.
     */
    public function frequentlyBoughtTogether(Product $product, int $limit = 4): Collection
    {
        $orderIds = OrderItem::query()
            ->where('product_id', $product->id)
            ->distinct()
            ->pluck('order_id');

        if ($orderIds->isEmpty()) {
            return collect();
        }

        $pairedIds = OrderItem::query()
            ->select('product_id', DB::raw('COUNT(*) as score'))
            ->whereIn('order_id', $orderIds)
            ->where('product_id', '!=', $product->id)
            ->groupBy('product_id')
            ->orderByDesc('score')
            ->limit($limit)
            ->pluck('product_id');

        if ($pairedIds->isEmpty()) {
            return collect();
        }

        return Product::query()
            ->where('status', 'published')
            ->whereIn('id', $pairedIds)
            ->get()
            ->sortBy(fn (Product $p) => $pairedIds->search($p->id))
            ->values();
    }

    /**
     * Lightweight "AI-like" recommender:
     * blends text affinity, price band, brand/category, co-purchase and popularity.
     * Not just same-category lookup.
     */
    public function smart(Product $product, int $limit = 8): Collection
    {
        $candidates = Product::query()
            ->where('status', 'published')
            ->whereKeyNot($product->id)
            ->with(['categories:id', 'tags:id,name,slug'])
            ->limit(80)
            ->get();

        if ($candidates->isEmpty()) {
            return collect();
        }

        $product->loadMissing(['categories:id', 'tags:id,name,slug']);
        $baseTokens = $this->tokenize($product->name.' '.$product->short_description.' '.$product->description);
        $baseCats = $product->categories->pluck('id');
        $baseTags = $product->tags->pluck('slug');
        $basePrice = max(1, $product->finalPrice());
        $coPurchaseScores = $this->coPurchaseScoreMap($product);

        $scored = $candidates->map(function (Product $candidate) use ($product, $baseTokens, $baseCats, $baseTags, $basePrice, $coPurchaseScores) {
            $score = 0.0;
            $reasons = [];

            $candTokens = $this->tokenize($candidate->name.' '.$candidate->short_description.' '.$candidate->description);
            $overlap = $baseTokens->intersect($candTokens)->count();
            $union = max(1, $baseTokens->merge($candTokens)->unique()->count());
            $textScore = $overlap / $union;
            $score += $textScore * 40;
            if ($textScore > 0.08) {
                $reasons[] = 'شباهت متنی/کاربری';
            }

            $priceRatio = abs($candidate->finalPrice() - $basePrice) / $basePrice;
            $priceScore = max(0, 1 - min(1, $priceRatio));
            $score += $priceScore * 15;
            if ($priceScore > 0.7) {
                $reasons[] = 'بازه قیمت نزدیک';
            }

            if ($product->brand_id && $candidate->brand_id === $product->brand_id) {
                $score += 12;
                $reasons[] = 'برند مشابه';
            }

            $catOverlap = $candidate->categories->pluck('id')->intersect($baseCats)->count();
            if ($catOverlap > 0) {
                $score += min(18, $catOverlap * 9);
                $reasons[] = 'دسته هم‌خانواده';
            }

            $tagOverlap = $candidate->tags->pluck('slug')->intersect($baseTags)->count();
            if ($tagOverlap > 0) {
                $score += min(12, $tagOverlap * 4);
                $reasons[] = 'برچسب مشترک';
            }

            $co = (float) ($coPurchaseScores[$candidate->id] ?? 0);
            if ($co > 0) {
                $score += min(25, log(1 + $co) * 10);
                $reasons[] = 'هم‌خرید واقعی کاربران';
            }

            if ($candidate->is_featured) {
                $score += 4;
            }

            // Mild diversity: slightly prefer complementary accessories for power products.
            if ($this->looksLikeAccessoryPair($product, $candidate)) {
                $score += 10;
                $reasons[] = 'مکمل هوشمند';
            }

            $candidate->setAttribute('ai_score', round($score, 2));
            $candidate->setAttribute('ai_reasons', array_values(array_unique($reasons)));

            return $candidate;
        })
            ->sortByDesc('ai_score')
            ->take($limit)
            ->values();

        return $scored;
    }

    /**
     * @return array<int, int>
     */
    private function coPurchaseScoreMap(Product $product): array
    {
        $orderIds = OrderItem::query()
            ->where('product_id', $product->id)
            ->distinct()
            ->pluck('order_id');

        if ($orderIds->isEmpty()) {
            return [];
        }

        return OrderItem::query()
            ->select('product_id', DB::raw('COUNT(*) as score'))
            ->whereIn('order_id', $orderIds)
            ->where('product_id', '!=', $product->id)
            ->groupBy('product_id')
            ->pluck('score', 'product_id')
            ->map(fn ($v) => (int) $v)
            ->all();
    }

    private function tokenize(?string $text): Collection
    {
        $normalized = Str::of((string) $text)
            ->lower()
            ->replaceMatches('/[^\p{L}\p{N}\s]+/u', ' ')
            ->squish()
            ->toString();

        $stop = collect(['و', 'در', 'با', 'از', 'برای', 'این', 'آن', 'به', 'که', 'یا', 'یک', 'محصول', 'نمونه']);

        return collect(preg_split('/\s+/u', $normalized) ?: [])
            ->filter(fn ($t) => mb_strlen($t) >= 2 && ! $stop->contains($t))
            ->values();
    }

    private function looksLikeAccessoryPair(Product $a, Product $b): bool
    {
        $ha = mb_strtolower($a->name.' '.$a->slug);
        $hb = mb_strtolower($b->name.' '.$b->slug);

        $pairs = [
            ['ups', 'cable'],
            ['ups', 'switch'],
            ['cctv', 'cable'],
            ['switch', 'cable'],
            ['priz', 'ups'],
            ['outlet', 'ups'],
            ['پریز', 'ups'],
            ['دوربین', 'کابل'],
            ['سوییچ', 'کابل'],
        ];

        foreach ($pairs as [$x, $y]) {
            if ((str_contains($ha, $x) && str_contains($hb, $y)) || (str_contains($ha, $y) && str_contains($hb, $x))) {
                return true;
            }
        }

        return false;
    }
}
