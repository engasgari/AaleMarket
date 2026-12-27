<div>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-semibold text-ink">{{ $category ? 'ویرایش دسته‌بندی' : 'دسته‌بندی جدید' }}</h1>
        </div>
        <a href="{{ route('admin.categories.index') }}" class="btn-ghost text-sm">بازگشت</a>
    </div>

    <form wire:submit="save" class="card-surface max-w-2xl space-y-4 rounded-md p-4">
        <div>
            <label class="label" for="parent_id">دسته والد</label>
            <select wire:model="parent_id" id="parent_id" class="input">
                <option value="">— ریشه —</option>
                @foreach ($parents as $parent)
                    <option value="{{ $parent->id }}">{{ $parent->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label" for="cat-name">نام</label>
            <input wire:model.live="name" id="cat-name" type="text" class="input">
            @error('name') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label" for="cat-slug">نامک</label>
            <input wire:model.live="slug" wire:focus="$set('slugManual', true)" id="cat-slug" type="text" class="input">
            @error('slug') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label" for="cat-image">عکس دسته‌بندی</label>
            <p class="mb-2 text-xs text-ink-muted">هر عکسی که بگذارید، برنامه پس‌زمینه را سفید می‌کند و مربع استاندارد دسته‌بندی می‌سازد. کل محصول داخل فریم می‌ماند و در صفحهٔ اصلی نمایش داده می‌شود.</p>
            <div class="flex flex-wrap items-center gap-3">
                <div class="relative h-24 w-24 shrink-0 overflow-hidden rounded-2xl border border-line bg-white">
                    @if ($image)
                        <img src="{{ $image->temporaryUrl() }}" alt="" class="absolute inset-0 h-full w-full object-cover">
                    @elseif ($libraryPath)
                        <img src="{{ '/storage/'.ltrim($libraryPath, '/') }}" alt="" class="absolute inset-0 h-full w-full object-contain">
                    @elseif ($category?->imageUrl())
                        <img src="{{ $category->imageUrl() }}" alt="" class="absolute inset-0 h-full w-full object-cover">
                    @else
                        <span class="flex h-full items-center justify-center text-[11px] text-ink-muted">بدون عکس</span>
                    @endif
                </div>
                <div class="flex flex-col items-start gap-2">
                    <input wire:model="image" id="cat-image" type="file" accept="image/jpeg,image/png,image/webp" class="text-sm">
                    <button type="button" wire:click="toggleLibrary" class="btn-secondary px-3 py-1.5 text-xs">انتخاب از عکس‌های سرور</button>
                    <div wire:loading wire:target="image" class="text-xs text-ink-muted">در حال بارگذاری…</div>
                    @if ($libraryPath)
                        <p class="text-xs text-ink-muted">عکس سرور انتخاب شد. با ذخیره، پس‌زمینه سفید می‌شود و برای این دسته ساخته می‌شود.</p>
                    @endif
                    @if ($category?->image_path)
                        <button type="button" wire:click="removeImage" wire:confirm="عکس این دسته حذف شود؟" class="btn-ghost px-2 py-1 text-xs text-danger">حذف عکس</button>
                    @endif
                </div>
            </div>
            @if ($libraryOpen)
                <div class="mt-3 rounded-md border border-line bg-white p-3">
                    <label class="label" for="library-search">جستجو در عکس‌های سرور</label>
                    <input wire:model.live.debounce.300ms="librarySearch" id="library-search" type="search" class="input" placeholder="نام محصول یا فایل">
                    <div class="mt-3 flex max-h-72 flex-wrap gap-2 overflow-y-auto">
                        @forelse ($libraryImages as $item)
                            <button
                                type="button"
                                wire:key="library-{{ $item['path'] }}"
                                wire:click="chooseLibraryImage(@js($item['path']))"
                                class="w-20 overflow-hidden rounded-md border border-line bg-white text-right {{ $libraryPath === $item['path'] ? 'ring-2 ring-primary' : '' }}"
                                title="{{ $item['label'] }}"
                            >
                                <img src="{{ $item['url'] }}" alt="" class="h-16 w-full bg-white object-contain">
                                <span class="block truncate px-1 py-1 text-[10px] text-ink-muted">{{ $item['label'] }}</span>
                            </button>
                        @empty
                            <p class="text-xs text-ink-muted">عکسی روی سرور پیدا نشد.</p>
                        @endforelse
                    </div>
                </div>
            @endif
            @error('image') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            @error('libraryPath') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label" for="cat-desc">توضیحات</label>
            <textarea wire:model="description" id="cat-desc" rows="3" class="input"></textarea>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="label" for="sort_order">ترتیب نمایش</label>
                <input wire:model="sort_order" id="sort_order" type="number" class="input">
            </div>
            <div class="flex items-end">
                <label class="inline-flex items-center gap-2 text-sm">
                    <input wire:model="is_active" type="checkbox" class="rounded border-line">
                    فعال
                </label>
            </div>
        </div>
        <div>
            <label class="label" for="seo_title">عنوان سئو</label>
            <input wire:model="seo_title" id="seo_title" type="text" class="input">
        </div>
        <div>
            <label class="label" for="seo_description">توضیحات سئو</label>
            <textarea wire:model="seo_description" id="seo_description" rows="2" class="input"></textarea>
        </div>
        <button type="submit" class="btn-primary" wire:loading.attr="disabled" wire:target="save">
            <span wire:loading.remove wire:target="save">ذخیره</span>
            <span wire:loading wire:target="save">در حال ساخت عکس دسته‌بندی…</span>
        </button>
    </form>
</div>