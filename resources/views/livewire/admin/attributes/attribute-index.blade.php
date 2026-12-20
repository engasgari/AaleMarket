<div>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-semibold text-ink">مشخصات فنی</h1>
            <p class="mt-1 text-sm text-ink-muted">تعریف ویژگی‌هایی مثل نوع اتصال، رنگ و کشور سازنده</p>
        </div>
        @can('products.create')
            <a href="{{ route('admin.attributes.create') }}" class="btn-primary text-sm">ویژگی جدید</a>
        @endcan
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink">
            {{ session('status') }}
        </div>
    @endif

    <div class="card-surface mb-4 rounded-md p-4">
        <label class="label" for="attribute-search">جستجو</label>
        <input wire:model.live.debounce.300ms="search" id="attribute-search" type="search" class="input" placeholder="نام ویژگی">
    </div>

    <div class="card-surface overflow-hidden rounded-md">
        <table class="min-w-full text-sm">
            <thead class="border-b border-line bg-surface-secondary text-ink-muted">
                <tr>
                    <th class="px-3 py-2 text-right font-medium">نام</th>
                    <th class="px-3 py-2 text-right font-medium">نوع</th>
                    <th class="px-3 py-2 text-right font-medium">مقادیر</th>
                    <th class="px-3 py-2 text-right font-medium">محصولات</th>
                    <th class="px-3 py-2 text-right font-medium">فیلتر</th>
                    <th class="px-3 py-2 text-right font-medium">ترتیب</th>
                    <th class="px-3 py-2"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($items as $attribute)
                    <tr wire:key="attribute-{{ $attribute->id }}">
                        <td class="px-3 py-2 font-medium text-ink">{{ $attribute->name }}</td>
                        <td class="px-3 py-2 text-ink-muted">{{ $attribute->type === 'text' ? 'متن آزاد' : 'انتخابی' }}</td>
                        <td class="px-3 py-2 text-ink-muted">{{ $attribute->values_count }}</td>
                        <td class="px-3 py-2 text-ink-muted">{{ $attribute->product_attributes_count }}</td>
                        <td class="px-3 py-2 text-ink-muted">{{ $attribute->is_filterable ? 'بله' : 'خیر' }}</td>
                        <td class="px-3 py-2 text-ink-muted">{{ $attribute->sort_order }}</td>
                        <td class="px-3 py-2">
                            <div class="flex flex-wrap justify-end gap-1">
                                @can('products.update')
                                    <a href="{{ route('admin.attributes.edit', $attribute) }}" class="btn-ghost text-xs py-1 px-2">ویرایش</a>
                                    <button
                                        type="button"
                                        wire:click="delete({{ $attribute->id }})"
                                        wire:confirm="این ویژگی و مقادیرش حذف می‌شوند. ادامه؟"
                                        class="btn-ghost text-xs py-1 px-2 text-danger"
                                    >حذف</button>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-3 py-8 text-center text-ink-muted">ویژگی‌ای تعریف نشده است.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        <div class="border-t border-line px-3 py-3">{{ $items->links() }}</div>
    </div>
</div>
