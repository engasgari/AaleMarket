<div>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-semibold text-ink">{{ $attribute ? 'ویرایش ویژگی' : 'ویژگی جدید' }}</h1>
            <p class="mt-1 text-sm text-ink-muted">مثال: نوع اتصال با مقادیر روکیسی و روکابلی</p>
        </div>
        <a href="{{ route('admin.attributes.index') }}" class="btn-ghost text-sm">بازگشت</a>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink">
            {{ session('status') }}
        </div>
    @endif

    <form wire:submit="save" class="space-y-6">
        <div class="card-surface max-w-3xl space-y-4 rounded-md p-4">
            <div>
                <label class="label" for="attribute-name">نام ویژگی</label>
                <input wire:model.live="name" id="attribute-name" type="text" class="input" placeholder="مثلاً نوع اتصال">
                @error('name') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label" for="attribute-slug">نامک</label>
                <input wire:model.live="slug" wire:focus="$set('slugManual', true)" id="attribute-slug" type="text" class="input">
                @error('slug') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>
            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label class="label" for="attribute-type">نوع</label>
                    <select wire:model.live="type" id="attribute-type" class="input">
                        <option value="select">انتخابی (لیست مقادیر)</option>
                        <option value="text">متن آزاد</option>
                    </select>
                </div>
                <div>
                    <label class="label" for="attribute-sort">ترتیب نمایش</label>
                    <input wire:model="sort_order" id="attribute-sort" type="number" class="input">
                </div>
                <div class="flex items-end">
                    <label class="inline-flex items-center gap-2 text-sm text-ink">
                        <input wire:model="is_filterable" type="checkbox" class="rounded border-line">
                        قابل فیلتر در فروشگاه
                    </label>
                </div>
            </div>
        </div>

        @if ($type === 'select')
            <div class="card-surface max-w-3xl rounded-md p-4">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-semibold text-ink">مقادیر قابل انتخاب</h2>
                        <p class="mt-1 text-xs text-ink-muted">ترتیب همین‌جا مشخص می‌شود</p>
                    </div>
                    <button type="button" wire:click="addValueRow" class="btn-secondary text-xs">افزودن مقدار</button>
                </div>

                @error('values') <p class="mb-3 text-xs text-danger">{{ $message }}</p> @enderror

                <div class="space-y-2">
                    @foreach ($values as $index => $row)
                        <div wire:key="attr-value-{{ $index }}-{{ $row['id'] ?? 'new' }}" class="flex flex-wrap items-center gap-2">
                            <input
                                wire:model="values.{{ $index }}.value"
                                type="text"
                                class="input flex-1"
                                placeholder="مثلاً روکیسی"
                            >
                            <button type="button" wire:click="moveValueUp({{ $index }})" class="btn-ghost text-xs py-1 px-2" @disabled($index === 0)>بالا</button>
                            <button type="button" wire:click="moveValueDown({{ $index }})" class="btn-ghost text-xs py-1 px-2" @disabled($index === count($values) - 1)>پایین</button>
                            <button type="button" wire:click="removeValueRow({{ $index }})" class="btn-ghost text-xs py-1 px-2 text-danger">حذف</button>
                        </div>
                    @endforeach
                </div>
            </div>
        @else
            <div class="card-surface max-w-3xl rounded-md border border-dashed border-line p-4 text-sm text-ink-muted">
                برای نوع متن آزاد، مقدار در ویرایش هر محصول نوشته می‌شود و لیست از پیش تعریف‌شده ندارد.
            </div>
        @endif

        <div class="flex gap-2">
            <button type="submit" class="btn-primary" wire:loading.attr="disabled">ذخیره</button>
            <a href="{{ route('admin.attributes.index') }}" class="btn-secondary">انصراف</a>
        </div>
    </form>
</div>
