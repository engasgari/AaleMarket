<div>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-semibold text-ink">{{ $product ? 'ویرایش محصول' : 'محصول جدید' }}</h1>
            <p class="mt-1 text-sm text-ink-muted">اطلاعات اصلی کاتالوگ</p>
        </div>
        <a href="{{ route('admin.products.index') }}" class="btn-ghost text-sm">بازگشت به فهرست</a>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink">
            {{ session('status') }}
        </div>
    @endif

    <form wire:submit="save" class="space-y-6">
        <div class="card-surface rounded-md p-4">
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="label" for="name">نام محصول</label>
                    <input wire:model.live="name" id="name" type="text" class="input @error('name') border-danger @enderror">
                    @error('name') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="slug">نامک (slug)</label>
                    <input wire:model.live="slug" wire:focus="$set('slugManual', true)" id="slug" type="text" class="input @error('slug') border-danger @enderror">
                    @error('slug') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="sku">SKU</label>
                    <input wire:model="sku" id="sku" type="text" class="input @error('sku') border-danger @enderror" @disabled($product)>
                    @error('sku') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="product_code">کد محصول</label>
                    <input wire:model="product_code" id="product_code" type="text" class="input">
                </div>
                <div>
                    <label class="label" for="brand_id">برند</label>
                    <select wire:model="brand_id" id="brand_id" class="input">
                        <option value="">— بدون برند —</option>
                        @foreach ($brands as $brand)
                            <option value="{{ $brand->id }}">{{ $brand->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="label">دسته‌بندی‌ها</label>
                    <select wire:model="category_ids" multiple class="input min-h-[120px]">
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                    @error('category_ids') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-2">
                    <label class="label" for="short_description">توضیح کوتاه</label>
                    <textarea wire:model="short_description" id="short_description" rows="2" class="input"></textarea>
                </div>
                <div class="sm:col-span-2">
                    <label class="label" for="description">توضیحات کامل</label>
                    <textarea wire:model="description" id="description" rows="5" class="input"></textarea>
                </div>
            </div>
        </div>

        <div class="card-surface rounded-md p-4">
            <h2 class="mb-4 text-sm font-semibold text-ink">قیمت و موجودی</h2>
            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label class="label" for="purchase_price">قیمت خرید (ریال)</label>
                    <input wire:model="purchase_price" id="purchase_price" type="number" min="0" class="input">
                </div>
                <div>
                    <label class="label" for="selling_price">قیمت فروش (ریال)</label>
                    <input wire:model="selling_price" id="selling_price" type="number" min="0" class="input">
                </div>
                <div>
                    <label class="label" for="discount_price">قیمت با تخفیف (ریال)</label>
                    <input wire:model="discount_price" id="discount_price" type="number" min="0" class="input">
                </div>
                <div>
                    <label class="label" for="min_order_qty">حداقل سفارش</label>
                    <input wire:model="min_order_qty" id="min_order_qty" type="number" min="1" class="input">
                </div>
                <div>
                    <label class="label" for="status">وضعیت</label>
                    <select wire:model="status" id="status" class="input">
                        <option value="draft">پیش‌نویس</option>
                        <option value="published">منتشر شده</option>
                        <option value="archived">آرشیو</option>
                    </select>
                </div>
                <div class="flex items-end">
                    <label class="inline-flex items-center gap-2 text-sm text-ink">
                        <input wire:model="is_featured" type="checkbox" class="rounded border-line">
                        محصول ویژه
                    </label>
                </div>
            </div>
        </div>

        <div class="card-surface rounded-md p-4">
            <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-sm font-semibold text-ink">تصاویر محصول</h2>
                    <p class="mt-1 text-xs text-ink-muted">چند عکس را با هم انتخاب کنید. قبل از بارگذاری، تصویرهای بزرگ کوچک می‌شوند. با بالا و پایین ترتیب نمایش را مشخص کنید. مورد «اصلی» در فهرست فروشگاه دیده می‌شود.</p>
                </div>
            </div>

            @if ($existingImages !== [])
                <div class="mb-4 flex flex-wrap gap-2">
                    @foreach ($existingImages as $index => $image)
                        <div wire:key="product-image-{{ $image['id'] }}" class="w-[5.75rem] overflow-hidden rounded-md border border-line bg-surface-secondary/40">
                            <div class="relative flex h-16 items-center justify-center bg-surface">
                                <img src="{{ $image['url'] }}" alt="" class="h-16 w-16 object-contain">
                                @if ($image['is_main'])
                                    <span class="absolute right-1 top-1 rounded bg-primary px-1 py-0.5 text-[10px] font-medium text-white">اصلی</span>
                                @endif
                            </div>
                            <div class="flex items-center justify-center gap-0.5 px-1 pt-1">
                                <button type="button" wire:click="moveImage({{ $image['id'] }}, -1)" class="btn-ghost px-1 py-0.5 text-[11px]" @disabled($index === 0) aria-label="انتقال به قبل">بالا</button>
                                <button type="button" wire:click="moveImage({{ $image['id'] }}, 1)" class="btn-ghost px-1 py-0.5 text-[11px]" @disabled($index === count($existingImages) - 1) aria-label="انتقال به بعد">پایین</button>
                            </div>
                            <div class="flex flex-col items-stretch gap-0.5 p-1">
                                @unless ($image['is_main'])
                                    <button type="button" wire:click="setMainImage({{ $image['id'] }})" class="btn-ghost px-1 py-0.5 text-[11px]">اصلی</button>
                                @else
                                    <span class="px-1 text-center text-[11px] text-ink-muted">تصویر اصلی</span>
                                @endunless
                                <button type="button" wire:click="deleteImage({{ $image['id'] }})" wire:confirm="این تصویر حذف شود؟" class="btn-ghost px-1 py-0.5 text-[11px] text-danger">حذف</button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            <div
                x-data="{
                    busy: false,
                    async shrink(file) {
                        if (! file.type.startsWith('image/') || file.type === 'image/gif') return file;
                        try {
                            const bitmap = await createImageBitmap(file);
                            const max = 1600;
                            const scale = Math.min(1, max / Math.max(bitmap.width, bitmap.height));
                            if (scale === 1 && file.size <= 450000) {
                                bitmap.close();
                                return file;
                            }
                            const canvas = document.createElement('canvas');
                            canvas.width = Math.max(1, Math.round(bitmap.width * scale));
                            canvas.height = Math.max(1, Math.round(bitmap.height * scale));
                            canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
                            bitmap.close();
                            const type = file.type === 'image/png' || file.type === 'image/webp' ? file.type : 'image/jpeg';
                            const blob = await new Promise((resolve) => canvas.toBlob(resolve, type, type === 'image/png' ? undefined : 0.82));
                            if (! blob || blob.size >= file.size) return file;
                            const ext = type === 'image/png' ? 'png' : (type === 'image/webp' ? 'webp' : 'jpg');
                            const name = file.name.replace(/\.[^.]+$/, '') + '.' + ext;
                            return new File([blob], name, { type });
                        } catch (error) {
                            return file;
                        }
                    },
                    async pick(event) {
                        const input = event.target;
                        const files = Array.from(input.files || []);
                        input.value = '';
                        if (! files.length || this.busy) return;
                        this.busy = true;
                        try {
                            const prepared = [];
                            for (const file of files) prepared.push(await this.shrink(file));
                            await new Promise((resolve, reject) => {
                                this.$wire.uploadMultiple('gallery_uploads', prepared, () => resolve(), () => reject());
                            });
                        } finally {
                            this.busy = false;
                        }
                    },
                }"
            >
                <label class="label" for="gallery_uploads">افزودن تصویر</label>
                <input
                    id="gallery_uploads"
                    type="file"
                    accept="image/jpeg,image/png,image/webp,image/gif"
                    multiple
                    class="block w-full text-sm text-ink-muted"
                    @change="pick($event)"
                    :disabled="busy"
                >
                <div x-show="busy" x-cloak class="mt-2 text-xs text-ink-muted">در حال آماده‌سازی و بارگذاری تصاویر…</div>
                <div wire:loading wire:target="gallery_uploads" class="mt-2 text-xs text-ink-muted">در حال بارگذاری تصاویر…</div>
            </div>
            @error('gallery_uploads') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            @error('gallery_uploads.*') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror

            @if ($gallery_uploads !== [])
                <div class="mt-3 flex flex-wrap gap-2">
                    @foreach ($gallery_uploads as $index => $upload)
                        @if ($upload)
                            <div wire:key="pending-upload-{{ $index }}" class="w-[5.75rem] overflow-hidden rounded-md border border-dashed border-line">
                                <div class="flex h-16 items-center justify-center bg-surface">
                                    <img src="{{ $upload->temporaryUrl() }}" alt="" class="h-16 w-16 object-contain">
                                </div>
                                <div class="flex items-center justify-center gap-0.5 px-1 pt-1">
                                    <button type="button" wire:click="movePendingUpload({{ $index }}, -1)" class="btn-ghost px-1 py-0.5 text-[11px]" @disabled($index === 0)>بالا</button>
                                    <button type="button" wire:click="movePendingUpload({{ $index }}, 1)" class="btn-ghost px-1 py-0.5 text-[11px]" @disabled($index === count($gallery_uploads) - 1)>پایین</button>
                                </div>
                                <div class="flex items-center justify-between px-1 pb-1">
                                    <span class="text-[10px] text-ink-muted">آماده</span>
                                    <button type="button" wire:click="removePendingUpload({{ $index }})" class="btn-ghost px-1 py-0.5 text-[11px] text-danger">حذف</button>
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>
            @endif
        </div>

        <div class="card-surface rounded-md p-4">
            <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-sm font-semibold text-ink">مشخصات فنی</h2>
                    <p class="mt-1 text-xs text-ink-muted">ویژگی‌ها را به ترتیب اضافه کنید؛ همین ترتیب در صفحه محصول نمایش داده می‌شود.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('admin.attributes.index') }}" class="btn-ghost text-xs py-1.5 px-2" target="_blank">مدیریت تعریف ویژگی‌ها</a>
                    <button type="button" wire:click="addSpecRow" class="btn-secondary text-xs">افزودن مشخصه</button>
                </div>
            </div>

            @if (count($specs) === 0)
                <p class="rounded-md border border-dashed border-line px-3 py-6 text-center text-sm text-ink-muted">
                    هنوز مشخصات فنی برای این محصول ثبت نشده است.
                </p>
            @else
                <div class="space-y-2">
                    <div
                        class="gap-2 px-1 text-xs font-medium text-ink-muted"
                        style="display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr) 7.5rem;align-items:center;"
                    >
                        <span>ویژگی</span>
                        <span>مقدار</span>
                        <span></span>
                    </div>
                    @foreach ($specs as $index => $spec)
                        @php
                            $selectedAttribute = filled($spec['attribute_id'] ?? null)
                                ? ($attributeMap[(int) $spec['attribute_id']] ?? null)
                                : null;
                            $isText = $selectedAttribute?->type === 'text';
                        @endphp
                        <div
                            wire:key="product-spec-{{ $index }}"
                            class="gap-2 rounded-md border border-line bg-surface-secondary/40 px-2 py-2"
                            style="display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr) 7.5rem;align-items:center;"
                        >
                            <div style="min-width:0;">
                                <select wire:model.live="specs.{{ $index }}.attribute_id" class="input" aria-label="ویژگی">
                                    <option value="">— انتخاب ویژگی —</option>
                                    @foreach ($specAttributes as $attribute)
                                        <option value="{{ $attribute->id }}">{{ $attribute->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div style="min-width:0;">
                                @if ($isText)
                                    <input
                                        wire:model="specs.{{ $index }}.value_text"
                                        type="text"
                                        class="input"
                                        placeholder="مقدار را بنویسید"
                                        aria-label="مقدار"
                                    >
                                @else
                                    <select
                                        wire:model="specs.{{ $index }}.attribute_value_id"
                                        class="input"
                                        aria-label="مقدار"
                                        @disabled(! $selectedAttribute)
                                    >
                                        <option value="">— انتخاب مقدار —</option>
                                        @if ($selectedAttribute)
                                            @foreach ($selectedAttribute->values as $value)
                                                <option value="{{ $value->id }}">{{ $value->value }}</option>
                                            @endforeach
                                        @endif
                                    </select>
                                @endif
                            </div>

                            <div class="flex items-center justify-end gap-1">
                                <button type="button" wire:click="moveSpecUp({{ $index }})" class="btn-ghost text-xs py-1 px-2" @disabled($index === 0)>بالا</button>
                                <button type="button" wire:click="moveSpecDown({{ $index }})" class="btn-ghost text-xs py-1 px-2" @disabled($index === count($specs) - 1)>پایین</button>
                                <button type="button" wire:click="removeSpecRow({{ $index }})" class="btn-ghost text-xs py-1 px-2 text-danger">حذف</button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            @if ($specAttributes->isEmpty())
                <p class="mt-3 text-xs text-ink-muted">
                    ابتدا از بخش
                    <a href="{{ route('admin.attributes.create') }}" class="text-primary hover:underline">مشخصات فنی</a>
                    ویژگی‌هایی مثل «نوع اتصال» را تعریف کنید.
                </p>
            @endif
        </div>

        <div class="card-surface rounded-md p-4">
            <h2 class="mb-4 text-sm font-semibold text-ink">سئو</h2>
            <div class="grid gap-4">
                <div>
                    <label class="label" for="seo_title">عنوان سئو</label>
                    <input wire:model="seo_title" id="seo_title" type="text" class="input">
                </div>
                <div>
                    <label class="label" for="seo_description">توضیحات سئو</label>
                    <textarea wire:model="seo_description" id="seo_description" rows="2" class="input"></textarea>
                </div>
            </div>
        </div>

        <div class="flex gap-2">
            <button type="submit" class="btn-primary" wire:loading.attr="disabled">ذخیره</button>
            <a href="{{ route('admin.products.index') }}" class="btn-secondary">انصراف</a>
        </div>
    </form>
</div>