<?php

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Models\Attribute;
use App\Modules\Catalog\Models\AttributeValue;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductAttribute;
use App\Modules\Catalog\Models\ProductImage;
use App\Support\Helpers\PersianSlug;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Laravel\Facades\Image;

class ProductService
{
    /**
     * @param  array<string, mixed>  $data
     * @param  list<int>  $categoryIds
     * @param  list<array{attribute_id?: int|string|null, attribute_value_id?: int|string|null, value_text?: ?string}>  $specs
     * @param  list<UploadedFile>  $gallery
     */
    public function create(array $data, array $categoryIds = [], ?UploadedFile $image = null, array $specs = [], array $gallery = []): Product
    {
        return DB::transaction(function () use ($data, $categoryIds, $image, $specs, $gallery) {
            $data['slug'] = $this->ensureUniqueSlug($data['slug'] ?? PersianSlug::make($data['name']));
            $data['sku'] = $this->ensureUniqueSku($data['sku'] ?? $this->generateSku());

            $uploads = $this->normalizeUploads($image, $gallery);

            if (($data['status'] ?? 'draft') === 'published' && empty($data['published_at'])) {
                $data['published_at'] = now();
            }

            /** @var Product $product */
            $product = Product::query()->create($data);

            $this->syncCategories($product, $categoryIds);
            $this->syncSpecs($product, $specs);
            $this->attachGallery($product, $uploads, replaceMain: true);

            return $product->fresh(['brand', 'categories', 'productAttributes', 'images']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<int>  $categoryIds
     * @param  list<array{attribute_id?: int|string|null, attribute_value_id?: int|string|null, value_text?: ?string}>  $specs
     */
    public function update(Product $product, array $data, array $categoryIds = [], ?UploadedFile $image = null, array $specs = [], array $gallery = []): Product
    {
        return DB::transaction(function () use ($product, $data, $categoryIds, $image, $specs, $gallery) {
            if (! empty($data['slug'])) {
                $data['slug'] = $this->ensureUniqueSlug($data['slug'], $product->id);
            }

            if (($data['status'] ?? $product->status) === 'published' && ! $product->published_at) {
                $data['published_at'] = now();
            }

            $product->update($data);
            $this->syncCategories($product, $categoryIds);
            $this->syncSpecs($product, $specs);

            $uploads = $this->normalizeUploads($image, $gallery);
            if ($uploads !== []) {
                $makeFirstMain = ! $product->images()->exists() && blank($product->main_image_path);
                $this->attachGallery($product, $uploads, replaceMain: $makeFirstMain);
            }

            $this->syncMainImagePath($product->fresh());

            return $product->fresh(['brand', 'categories', 'productAttributes', 'images']);
        });
    }

    public function deleteGalleryImage(Product $product, ProductImage $image): void
    {
        if ((int) $image->product_id !== (int) $product->id) {
            return;
        }

        DB::transaction(function () use ($product, $image) {
            $path = $image->path;
            $wasMain = (bool) $image->is_main;
            $image->delete();

            $stillUsed = ProductImage::query()->where('path', $path)->exists()
                || Product::query()->where('main_image_path', $path)->where('id', '!=', $product->id)->exists();

            if (! $stillUsed) {
                $this->deleteImageFile($path);
            }

            if ($wasMain || $product->main_image_path === $path) {
                $next = $product->images()->orderBy('sort_order')->orderBy('id')->first();
                if ($next) {
                    $product->images()->update(['is_main' => false]);
                    $next->update(['is_main' => true]);
                    $product->update(['main_image_path' => $next->path]);
                } else {
                    $product->update(['main_image_path' => null]);
                }
            }
        });
    }

    public function moveGalleryImage(Product $product, ProductImage $image, int $offset): void
    {
        if ((int) $image->product_id !== (int) $product->id || $offset === 0) {
            return;
        }

        DB::transaction(function () use ($product, $image, $offset) {
            $images = $product->images()->orderBy('sort_order')->orderBy('id')->get()->values();
            $index = $images->search(fn (ProductImage $row) => (int) $row->id === (int) $image->id);
            $target = $index === false ? null : $index + $offset;

            if ($index === false || $target < 0 || $target >= $images->count()) {
                return;
            }

            $moved = $images[$index];
            $images[$index] = $images[$target];
            $images[$target] = $moved;

            foreach ($images as $order => $row) {
                if ((int) $row->sort_order !== $order) {
                    $row->update(['sort_order' => $order]);
                }
            }
        });
    }

    public function markMainImage(Product $product, ProductImage $image): void
    {
        if ((int) $image->product_id !== (int) $product->id) {
            return;
        }

        DB::transaction(function () use ($product, $image) {
            $product->images()->update(['is_main' => false]);
            $image->update(['is_main' => true, 'sort_order' => 0]);
            $product->update(['main_image_path' => $image->path]);
        });
    }

    public function duplicate(Product $product): Product
    {
        return DB::transaction(function () use ($product) {
            $product->loadMissing(['categories', 'productAttributes']);

            $copy = $product->replicate();
            $copy->name = $product->name.' (کپی)';
            $copy->slug = $this->ensureUniqueSlug(PersianSlug::make($copy->name));
            $copy->sku = $this->ensureUniqueSku($this->generateSku());
            $copy->status = 'draft';
            $copy->published_at = null;
            $copy->is_featured = false;
            $copy->save();

            $categoryIds = $product->categories->pluck('id')->all();
            $this->syncCategories($copy, $categoryIds);

            $specs = $product->productAttributes
                ->map(fn (ProductAttribute $row) => [
                    'attribute_id' => $row->attribute_id,
                    'attribute_value_id' => $row->attribute_value_id,
                    'value_text' => $row->value_text,
                ])
                ->all();
            $this->syncSpecs($copy, $specs);

            return $copy->fresh(['brand', 'categories', 'productAttributes']);
        });
    }

    protected function syncCategories(Product $product, array $categoryIds): void
    {
        $categoryIds = array_values(array_unique(array_filter($categoryIds)));

        $sync = [];
        foreach ($categoryIds as $index => $id) {
            $sync[$id] = ['is_primary' => $index === 0];
        }

        $product->categories()->sync($sync);
    }

    /**
     * @param  list<array{attribute_id?: int|string|null, attribute_value_id?: int|string|null, value_text?: ?string}>  $specs
     */
    public function syncSpecs(Product $product, array $specs): void
    {
        $seenAttributeIds = [];
        $rows = [];

        foreach (array_values($specs) as $index => $spec) {
            $attributeId = (int) ($spec['attribute_id'] ?? 0);
            if ($attributeId <= 0 || isset($seenAttributeIds[$attributeId])) {
                continue;
            }

            $attribute = Attribute::query()->find($attributeId);
            if (! $attribute) {
                continue;
            }

            $valueId = isset($spec['attribute_value_id']) && $spec['attribute_value_id'] !== '' && $spec['attribute_value_id'] !== null
                ? (int) $spec['attribute_value_id']
                : null;
            $valueText = isset($spec['value_text']) ? trim((string) $spec['value_text']) : '';

            if ($attribute->type === 'select') {
                if (! $valueId) {
                    continue;
                }

                $belongs = AttributeValue::query()
                    ->where('attribute_id', $attribute->id)
                    ->where('id', $valueId)
                    ->exists();

                if (! $belongs) {
                    continue;
                }

                $valueText = null;
            } else {
                if ($valueText === '') {
                    continue;
                }
                $valueId = null;
            }

            $seenAttributeIds[$attributeId] = true;
            $rows[] = [
                'product_id' => $product->id,
                'attribute_id' => $attributeId,
                'attribute_value_id' => $valueId,
                'value_text' => $valueText,
                'sort_order' => $index,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        ProductAttribute::query()->where('product_id', $product->id)->delete();

        if ($rows !== []) {
            ProductAttribute::query()->insert($rows);
        }
    }

    /**
     * @param  list<UploadedFile|null>  $gallery
     * @return list<UploadedFile>
     */
    protected function normalizeUploads(?UploadedFile $image, array $gallery): array
    {
        $files = [];

        if ($image instanceof UploadedFile) {
            $files[] = $image;
        }

        foreach ($gallery as $file) {
            if ($file instanceof UploadedFile) {
                $files[] = $file;
            }
        }

        return $files;
    }

    /**
     * @param  list<UploadedFile>  $uploads
     */
    protected function attachGallery(Product $product, array $uploads, bool $replaceMain = false): void
    {
        if ($uploads === []) {
            return;
        }

        $nextOrder = (int) $product->images()->max('sort_order');
        $hasMain = $product->images()->where('is_main', true)->exists() || filled($product->main_image_path);

        foreach ($uploads as $index => $file) {
            $path = $this->storeImage($file);
            $isMain = ($replaceMain && $index === 0) || (! $hasMain && $index === 0);

            if ($isMain) {
                $product->images()->update(['is_main' => false]);
                $product->update(['main_image_path' => $path]);
                $hasMain = true;
            }

            ProductImage::query()->create([
                'product_id' => $product->id,
                'path' => $path,
                'alt' => $product->name,
                'sort_order' => $isMain ? 0 : ++$nextOrder,
                'is_main' => $isMain,
            ]);
        }
    }

    public function syncMainImagePath(Product $product): void
    {
        $main = $product->images()->where('is_main', true)->first()
            ?? $product->images()->orderBy('sort_order')->orderBy('id')->first();

        if ($main) {
            if (! $main->is_main) {
                $main->update(['is_main' => true]);
            }
            if ($product->main_image_path !== $main->path) {
                $product->update(['main_image_path' => $main->path]);
            }

            return;
        }

        if (filled($product->main_image_path)) {
            ProductImage::query()->create([
                'product_id' => $product->id,
                'path' => $product->main_image_path,
                'alt' => $product->name,
                'sort_order' => 0,
                'is_main' => true,
            ]);
        }
    }

    protected function storeImage(UploadedFile $image): string
    {
        $disk = Storage::disk('public');
        $disk->makeDirectory('products');

        try {
            if (class_exists(Image::class)) {
                $encoded = (string) Image::decodePath($image->getRealPath())
                    ->scaleDown(width: 1600)
                    ->encodeUsingFileExtension('jpg', quality: 85);
                $path = 'products/'.Str::uuid()->toString().'.jpg';
                $disk->put($path, $encoded);

                return $path;
            }
        } catch (\Throwable) {
            // Fall back when Intervention API is unavailable/mismatched.
        }

        $extension = strtolower((string) $image->getClientOriginalExtension()) ?: 'jpg';
        $filename = Str::uuid()->toString().'.'.$extension;
        $disk->putFileAs('products', $image, $filename);

        return 'products/'.$filename;
    }

    protected function deleteImageFile(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }

    protected function ensureUniqueSlug(string $slug, ?int $exceptId = null): string
    {
        $base = PersianSlug::make($slug) ?: 'product';
        $candidate = $base;
        $i = 1;

        while ($this->slugExists($candidate, $exceptId)) {
            $candidate = $base.'-'.$i;
            $i++;
        }

        return $candidate;
    }

    protected function slugExists(string $slug, ?int $exceptId = null): bool
    {
        return Product::query()
            ->withTrashed()
            ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
            ->where('slug', $slug)
            ->exists();
    }

    protected function ensureUniqueSku(string $sku): string
    {
        $base = $sku;
        $candidate = $base;
        $i = 1;

        while (Product::query()->withTrashed()->where('sku', $candidate)->exists()) {
            $candidate = $base.'-'.$i;
            $i++;
        }

        return $candidate;
    }

    protected function generateSku(): string
    {
        return 'SKU-'.strtoupper(Str::random(8));
    }
}