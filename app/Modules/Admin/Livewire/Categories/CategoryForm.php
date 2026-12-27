<?php

namespace App\Modules\Admin\Livewire\Categories;

use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductImage;
use App\Modules\Categories\Models\Category;
use App\Modules\Categories\Services\CategoryImageFitter;
use App\Support\Helpers\PersianSlug;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Layout('layouts.admin')]
class CategoryForm extends Component
{
    use WithFileUploads;

    public ?Category $category = null;

    public ?TemporaryUploadedFile $image = null;

    public ?string $libraryPath = null;

    public bool $libraryOpen = false;

    public string $librarySearch = '';

    public ?int $parent_id = null;

    public string $name = '';

    public string $slug = '';

    public bool $slugManual = false;

    public ?string $description = null;

    public bool $is_active = true;

    public int $sort_order = 0;

    public ?string $seo_title = null;

    public ?string $seo_description = null;

    public function mount(?Category $category = null): void
    {
        $this->category = $category;

        if ($category) {
            $this->authorize('categories.update');
            $this->name = $category->name;
            $this->slug = $category->slug;
            $this->slugManual = true;
            $this->parent_id = $category->parent_id;
            $this->description = $category->description;
            $this->is_active = (bool) $category->is_active;
            $this->sort_order = (int) $category->sort_order;
            $this->seo_title = $category->seo_title;
            $this->seo_description = $category->seo_description;
        } else {
            $this->authorize('categories.create');
        }
    }

    public function updatedName(string $value): void
    {
        if (! $this->slugManual) {
            $this->slug = PersianSlug::make($value);
        }
    }

    public function updatedImage(): void
    {
        $this->libraryPath = null;
    }

    public function toggleLibrary(): void
    {
        $this->category ? $this->authorize('categories.update') : $this->authorize('categories.create');
        $this->libraryOpen = ! $this->libraryOpen;
    }

    public function chooseLibraryImage(string $path): void
    {
        $this->category ? $this->authorize('categories.update') : $this->authorize('categories.create');

        abort_unless($this->libraryPathAllowed($path), 404);

        $this->libraryPath = $path;
        $this->image = null;
        $this->libraryOpen = false;
    }

    public function save(): void
    {
        $this->category ? $this->authorize('categories.update') : $this->authorize('categories.create');

        $categoryId = $this->category?->id;

        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'required',
                'string',
                'max:255',
                Rule::unique('categories', 'slug')->ignore($categoryId),
            ],
            'parent_id' => [
                'nullable',
                'integer',
                'exists:categories,id',
                Rule::notIn(array_filter([$categoryId])),
            ],
            'description' => ['nullable', 'string'],
            'is_active' => ['boolean'],
            'sort_order' => ['integer'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'libraryPath' => ['nullable', 'string', 'max:255'],
        ]);

        $payload = [
            'parent_id' => $this->parent_id ?: null,
            'name' => $this->name,
            'slug' => PersianSlug::make($this->slug),
            'description' => $this->description,
            'is_active' => $this->is_active,
            'sort_order' => $this->sort_order,
            'seo_title' => $this->seo_title,
            'seo_description' => $this->seo_description,
        ];

        $source = null;
        if ($this->image) {
            $source = $this->image->get();
        } elseif (filled($this->libraryPath)) {
            abort_unless($this->libraryPathAllowed($this->libraryPath), 404);
            $source = Storage::disk('public')->get($this->libraryPath);
        }

        if (is_string($source) && $source !== '') {
            try {
                $fitted = app(CategoryImageFitter::class)->fit($source);
            } catch (\Throwable) {
                $this->addError('image', 'ساخت عکس دسته‌بندی انجام نشد. دوباره تلاش کنید.');

                return;
            }

            $payload['image_path'] = 'categories/'.Str::uuid().'.jpg';
            Storage::disk('public')->put($payload['image_path'], $fitted);
            $this->deleteImageFile($this->category?->image_path);
            $this->image = null;
            $this->libraryPath = null;
        }

        if ($this->category) {
            $this->category->update($payload);
            session()->flash('status', 'دسته‌بندی به‌روزرسانی شد.');
            $this->redirect(route('admin.categories.edit', $this->category), navigate: true);

            return;
        }

        $category = Category::query()->create($payload);
        session()->flash('status', 'دسته‌بندی ایجاد شد.');
        $this->redirect(route('admin.categories.edit', $category), navigate: true);
    }

    public function removeImage(): void
    {
        $this->authorize('categories.update');

        if ($this->category) {
            $this->deleteImageFile($this->category->image_path);
            $this->category->update(['image_path' => null]);
        }

        $this->image = null;
        $this->libraryPath = null;
    }

    protected function deleteImageFile(?string $path): void
    {
        if ($path && ! str_starts_with($path, 'http')) {
            Storage::disk('public')->delete(ltrim($path, '/'));
        }
    }

    public function render(): View
    {
        $parents = Category::query()
            ->when($this->category, fn ($q) => $q->where('id', '!=', $this->category->id))
            ->orderBy('name')
            ->get(['id', 'name', 'parent_id']);

        return view('livewire.admin.categories.category-form', [
            'parents' => $parents,
            'libraryImages' => $this->libraryOpen ? $this->libraryImages() : [],
        ])->title($this->category ? 'ویرایش دسته‌بندی' : 'دسته‌بندی جدید');
    }

    /**
     * @return list<array{path: string, url: string, label: string}>
     */
    private function libraryImages(): array
    {
        $labels = [];

        foreach (ProductImage::query()->with('product:id,name')->get(['id', 'product_id', 'path', 'alt']) as $image) {
            if (filled($image->path)) {
                $labels[$image->path] = $image->product?->name ?: ($image->alt ?: basename($image->path));
            }
        }

        foreach (Product::query()->whereNotNull('main_image_path')->get(['id', 'name', 'main_image_path']) as $product) {
            $labels[$product->main_image_path] ??= $product->name;
        }

        foreach (Category::query()->whereNotNull('image_path')->get(['id', 'name', 'image_path']) as $category) {
            $labels[$category->image_path] ??= $category->name;
        }

        $disk = Storage::disk('public');
        $items = [];

        foreach (['products', 'categories'] as $directory) {
            foreach ($disk->files($directory) as $path) {
                if (! $this->libraryPathAllowed($path)) {
                    continue;
                }

                $label = $labels[$path] ?? basename($path);
                if ($this->librarySearch !== '' && ! str_contains(mb_strtolower($label.' '.$path), mb_strtolower($this->librarySearch))) {
                    continue;
                }

                $items[] = [
                    'path' => $path,
                    'url' => '/storage/'.$path,
                    'label' => $label,
                ];
            }
        }

        return $items;
    }

    private function libraryPathAllowed(string $path): bool
    {
        $path = ltrim(str_replace('\\', '/', $path), '/');

        return (bool) preg_match('#^(products|categories)/[A-Za-z0-9._-]+\.(jpe?g|png|webp)$#i', $path)
            && Storage::disk('public')->exists($path);
    }
}
