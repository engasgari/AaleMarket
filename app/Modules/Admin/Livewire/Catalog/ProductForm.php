<?php

namespace App\Modules\Admin\Livewire\Catalog;

use App\Modules\Catalog\Models\Attribute;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductImage;
use App\Modules\Catalog\Services\ProductService;
use App\Modules\Categories\Models\Category;
use App\Support\Helpers\PersianSlug;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.admin')]
class ProductForm extends Component
{
    use WithFileUploads;

    public ?Product $product = null;

    public string $name = '';

    public string $slug = '';

    public bool $slugManual = false;

    public string $sku = '';

    public ?string $product_code = null;

    public ?int $brand_id = null;

    /** @var list<int> */
    public array $category_ids = [];

    public ?string $short_description = null;

    public ?string $description = null;

    public int $purchase_price = 0;

    public int $selling_price = 0;

    public ?int $discount_price = null;

    public int $min_order_qty = 1;

    public string $status = 'draft';

    public bool $is_featured = false;

    public ?string $seo_title = null;

    public ?string $seo_description = null;

    /** @var array<int, mixed> */
    public array $gallery_uploads = [];

    public ?string $existing_main_image = null;

    /** @var list<array{attribute_id: string, attribute_value_id: string, value_text: string}> */
    public array $specs = [];

    public function mount(?Product $product = null): void
    {
        if ($product?->exists) {
            $this->product = $product;
            $this->authorize('products.update');
            app(ProductService::class)->syncMainImagePath($product);
            $this->fillFromProduct($product->fresh() ?? $product);
        } else {
            $this->product = null;
            $this->authorize('products.create');
            $this->specs = [];
        }
    }

    public function getTitle(): string
    {
        return $this->product ? 'ویرایش محصول' : 'محصول جدید';
    }

    public function updatedName(string $value): void
    {
        if (! $this->slugManual) {
            $this->slug = PersianSlug::make($value);
        }
    }

    public function updatedSpecs($value, string $key): void
    {
        // When attribute changes, clear previous value selection.
        if (str_ends_with($key, '.attribute_id')) {
            $index = (int) explode('.', $key)[0];
            if (isset($this->specs[$index])) {
                $this->specs[$index]['attribute_value_id'] = '';
                $this->specs[$index]['value_text'] = '';
            }
        }
    }

    public function addSpecRow(): void
    {
        $this->specs[] = [
            'attribute_id' => '',
            'attribute_value_id' => '',
            'value_text' => '',
        ];
    }

    public function removeSpecRow(int $index): void
    {
        unset($this->specs[$index]);
        $this->specs = array_values($this->specs);
    }

    public function moveSpecUp(int $index): void
    {
        if ($index <= 0 || ! isset($this->specs[$index])) {
            return;
        }

        $tmp = $this->specs[$index - 1];
        $this->specs[$index - 1] = $this->specs[$index];
        $this->specs[$index] = $tmp;
        $this->specs = array_values($this->specs);
    }

    public function moveSpecDown(int $index): void
    {
        if (! isset($this->specs[$index + 1])) {
            return;
        }

        $tmp = $this->specs[$index + 1];
        $this->specs[$index + 1] = $this->specs[$index];
        $this->specs[$index] = $tmp;
        $this->specs = array_values($this->specs);
    }

    protected function fillFromProduct(Product $product): void
    {
        $product->loadMissing(['categories', 'productAttributes', 'images']);

        $this->name = $product->name;
        $this->slug = $product->slug;
        $this->slugManual = true;
        $this->sku = $product->sku;
        $this->product_code = $product->product_code;
        $this->brand_id = $product->brand_id;
        $this->category_ids = $product->categories->pluck('id')->map(fn ($id) => (int) $id)->all();
        $this->short_description = $product->short_description;
        $this->description = $product->description;
        $this->purchase_price = (int) $product->purchase_price;
        $this->selling_price = (int) $product->selling_price;
        $this->discount_price = $product->discount_price !== null ? (int) $product->discount_price : null;
        $this->min_order_qty = (int) $product->min_order_qty;
        $this->status = $product->status;
        $this->is_featured = (bool) $product->is_featured;
        $this->seo_title = $product->seo_title;
        $this->seo_description = $product->seo_description;
        $this->existing_main_image = $product->main_image_path;
        $this->specs = $product->productAttributes
            ->map(fn ($row) => [
                'attribute_id' => (string) $row->attribute_id,
                'attribute_value_id' => $row->attribute_value_id ? (string) $row->attribute_value_id : '',
                'value_text' => (string) ($row->value_text ?? ''),
            ])
            ->values()
            ->all();
    }

    public function save(ProductService $productService): void
    {
        if ($this->product) {
            $this->authorize('products.update');
        } else {
            $this->authorize('products.create');
        }

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255'],
            'sku' => ['required', 'string', 'max:255'],
            'product_code' => ['nullable', 'string', 'max:255'],
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],
            'category_ids' => ['array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
            'short_description' => ['nullable', 'string'],
            'description' => ['nullable', 'string'],
            'purchase_price' => ['required', 'integer', 'min:0'],
            'selling_price' => ['required', 'integer', 'min:0'],
            'discount_price' => ['nullable', 'integer', 'min:0'],
            'min_order_qty' => ['required', 'integer', 'min:1'],
            'status' => ['required', 'in:draft,published,archived'],
            'is_featured' => ['boolean'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string'],
            'specs' => ['array'],
            'specs.*.attribute_id' => ['nullable', 'integer', 'exists:attributes,id'],
            'specs.*.attribute_value_id' => ['nullable', 'integer', 'exists:attribute_values,id'],
            'specs.*.value_text' => ['nullable', 'string', 'max:1000'],
        ];

        if ($this->gallery_uploads !== []) {
            $rules['gallery_uploads'] = ['array', 'max:20'];
            $rules['gallery_uploads.*'] = ['image', 'mimes:jpg,jpeg,png,webp,gif', 'max:8192'];
        }

        if (! $this->product) {
            $rules['sku'][] = 'unique:products,sku';
        }

        $this->validate($rules, [
            'gallery_uploads.max' => 'حداکثر ۲۰ تصویر می‌توانید انتخاب کنید.',
            'gallery_uploads.*.image' => 'فقط فایل تصویری مجاز است.',
            'gallery_uploads.*.mimes' => 'فرمت تصویر باید JPG، PNG، WEBP یا GIF باشد.',
            'gallery_uploads.*.max' => 'حجم هر تصویر نباید بیشتر از ۸ مگابایت باشد.',
            'gallery_uploads.*.uploaded' => 'بارگذاری تصویر ناموفق بود. حجم فایل را کمتر از ۸ مگابایت کنید و دوباره تلاش کنید.',
        ], [
            'name' => 'نام',
            'slug' => 'نامک',
            'sku' => 'SKU',
            'gallery_uploads' => 'تصاویر محصول',
            'gallery_uploads.*' => 'تصویر محصول',
        ]);

        $data = [
            'name' => $this->name,
            'slug' => $this->slug,
            'sku' => $this->sku,
            'product_code' => $this->product_code,
            'brand_id' => $this->brand_id ?: null,
            'short_description' => $this->short_description,
            'description' => $this->description,
            'purchase_price' => $this->purchase_price,
            'selling_price' => $this->selling_price,
            'discount_price' => $this->discount_price,
            'min_order_qty' => $this->min_order_qty,
            'status' => $this->status,
            'is_featured' => $this->is_featured,
            'seo_title' => $this->seo_title,
            'seo_description' => $this->seo_description,
        ];

        $gallery = array_values(array_filter($this->gallery_uploads));

        if ($this->product) {
            $productService->update($this->product, $data, $this->category_ids, null, $this->specs, $gallery);
            session()->flash('status', 'محصول به‌روزرسانی شد.');
            $this->redirect(route('admin.products.edit', $this->product), navigate: true);

            return;
        }

        $product = $productService->create($data, $this->category_ids, null, $this->specs, $gallery);
        session()->flash('status', 'محصول ایجاد شد.');
        $this->redirect(route('admin.products.edit', $product), navigate: true);
    }

    public function removePendingUpload(int $index): void
    {
        unset($this->gallery_uploads[$index]);
        $this->gallery_uploads = array_values($this->gallery_uploads);
    }

    public function movePendingUpload(int $index, int $offset): void
    {
        $target = $index + $offset;
        if (! isset($this->gallery_uploads[$index], $this->gallery_uploads[$target])) {
            return;
        }

        $current = $this->gallery_uploads[$index];
        $this->gallery_uploads[$index] = $this->gallery_uploads[$target];
        $this->gallery_uploads[$target] = $current;
        $this->gallery_uploads = array_values($this->gallery_uploads);
    }

    public function moveImage(int $imageId, int $offset, ProductService $productService): void
    {
        if (! $this->product) {
            return;
        }

        $this->authorize('products.update');

        $image = ProductImage::query()
            ->where('product_id', $this->product->id)
            ->whereKey($imageId)
            ->first();

        if (! $image) {
            return;
        }

        $productService->moveGalleryImage($this->product, $image, $offset);
        $this->product->unsetRelation('images');
        $this->product->load('images');
    }

    public function deleteImage(int $imageId, ProductService $productService): void
    {
        if (! $this->product) {
            return;
        }

        $this->authorize('products.update');

        $image = ProductImage::query()
            ->where('product_id', $this->product->id)
            ->whereKey($imageId)
            ->first();

        if (! $image) {
            return;
        }

        $productService->deleteGalleryImage($this->product, $image);
        $this->product->refresh()->load('images');
        $this->existing_main_image = $this->product->main_image_path;
    }

    public function setMainImage(int $imageId, ProductService $productService): void
    {
        if (! $this->product) {
            return;
        }

        $this->authorize('products.update');

        $image = ProductImage::query()
            ->where('product_id', $this->product->id)
            ->whereKey($imageId)
            ->first();

        if (! $image) {
            return;
        }

        $productService->markMainImage($this->product, $image);
        $this->product->refresh()->load('images');
        $this->existing_main_image = $this->product->main_image_path;
    }

    public function render(): View
    {
        $specAttributes = Attribute::query()
            ->with(['values'])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('livewire.admin.catalog.product-form', [
            'brands' => Brand::query()->orderBy('name')->get(['id', 'name']),
            'categories' => Category::query()->orderBy('name')->get(['id', 'name', 'parent_id']),
            'specAttributes' => $specAttributes,
            'attributeMap' => $specAttributes->keyBy('id'),
            'existingImages' => $this->product
                ? $this->product->images->map(fn (ProductImage $image) => [
                    'id' => $image->id,
                    'url' => '/storage/'.ltrim((string) $image->path, '/'),
                    'is_main' => (bool) $image->is_main || $image->path === $this->existing_main_image,
                ])->values()->all()
                : [],
        ])->title($this->getTitle());
    }
}
