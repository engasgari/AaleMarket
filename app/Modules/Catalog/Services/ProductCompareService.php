<?php

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Session;

class ProductCompareService
{
    public const SESSION_KEY = 'product_compare_ids';

    public const MAX_ITEMS = 4;

    /**
     * @return list<int>
     */
    public function ids(): array
    {
        return array_values(array_unique(array_map('intval', Session::get(self::SESSION_KEY, []))));
    }

    public function count(): int
    {
        return count($this->ids());
    }

    public function contains(int $productId): bool
    {
        return in_array($productId, $this->ids(), true);
    }

    public function toggle(int $productId): string
    {
        $ids = $this->ids();

        if (in_array($productId, $ids, true)) {
            $ids = array_values(array_filter($ids, fn ($id) => $id !== $productId));
            Session::put(self::SESSION_KEY, $ids);

            return 'removed';
        }

        if (count($ids) >= self::MAX_ITEMS) {
            throw new \RuntimeException('حداکثر '.self::MAX_ITEMS.' کالا برای مقایسه مجاز است.');
        }

        $ids[] = $productId;
        Session::put(self::SESSION_KEY, $ids);

        return 'added';
    }

    public function remove(int $productId): void
    {
        $ids = array_values(array_filter($this->ids(), fn ($id) => $id !== $productId));
        Session::put(self::SESSION_KEY, $ids);
    }

    public function clear(): void
    {
        Session::forget(self::SESSION_KEY);
    }

    public function products(): Collection
    {
        $ids = $this->ids();
        if ($ids === []) {
            return collect();
        }

        return Product::query()
            ->where('status', 'published')
            ->whereIn('id', $ids)
            ->with(['brand', 'productAttributes.attribute', 'productAttributes.attributeValue'])
            ->get()
            ->sortBy(fn (Product $p) => array_search($p->id, $ids, true))
            ->values();
    }
}
