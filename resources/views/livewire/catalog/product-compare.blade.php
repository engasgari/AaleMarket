@php
    use App\Support\Helpers\Money;
@endphp

<div class="container-store py-10">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold text-ink">مقایسه کالا</h1>
            <p class="mt-1 text-sm text-ink-muted">تا ۴ کالا را کنار هم مقایسه کنید</p>
        </div>
        @if($products->isNotEmpty())
            <button type="button" wire:click="clear" class="btn-ghost text-sm">خالی کردن لیست</button>
        @endif
    </div>

    @if($products->isEmpty())
        <div class="card-surface mt-8 bg-surface p-10 text-center">
            <p class="text-ink-muted">هنوز کالایی برای مقایسه انتخاب نشده است.</p>
            <a href="{{ route('products.index') }}" class="btn-primary mt-4 inline-flex">مشاهده محصولات</a>
        </div>
    @else
        <div class="mt-8 overflow-x-auto">
            <table class="min-w-full border-collapse text-sm">
                <thead>
                    <tr>
                        <th class="sticky right-0 z-10 w-40 bg-surface-secondary p-3 text-right font-medium text-ink-muted"></th>
                        @foreach($products as $product)
                            <th class="min-w-[200px] border border-line bg-surface p-4 align-top">
                                <div class="relative">
                                    <button
                                        type="button"
                                        wire:click="remove({{ $product->id }})"
                                        class="absolute left-0 top-0 text-ink-muted hover:text-danger"
                                        title="حذف"
                                    >×</button>
                                    <a href="{{ route('products.show', $product) }}" class="block">
                                        @if($product->mainImageUrl())
                                            <img src="{{ $product->mainImageUrl() }}" alt="" class="mx-auto h-28 w-28 object-contain">
                                        @endif
                                        <p class="mt-3 line-clamp-2 font-medium text-ink hover:text-primary">{{ $product->name }}</p>
                                    </a>
                                    <div class="mt-2">
                                        <span class="font-semibold">{{ Money::format($product->finalPrice()) }}</span>
                                    </div>
                                    <a href="{{ route('products.show', $product) }}" class="btn-primary mt-3 w-full text-xs">مشاهده کالا</a>
                                </div>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <th class="sticky right-0 z-10 border border-line bg-surface-secondary p-3 text-right font-medium text-ink-muted">برند</th>
                        @foreach($products as $product)
                            <td class="border border-line p-3 text-center">{{ $product->brand?->name ?: '—' }}</td>
                        @endforeach
                    </tr>
                    <tr>
                        <th class="sticky right-0 z-10 border border-line bg-surface-secondary p-3 text-right font-medium text-ink-muted">کد کالا</th>
                        @foreach($products as $product)
                            <td class="border border-line p-3 text-center" dir="ltr">{{ $product->sku }}</td>
                        @endforeach
                    </tr>
                    <tr>
                        <th class="sticky right-0 z-10 border border-line bg-surface-secondary p-3 text-right font-medium text-ink-muted">قیمت</th>
                        @foreach($products as $product)
                            <td class="border border-line p-3 text-center font-semibold">{{ Money::format($product->finalPrice()) }}</td>
                        @endforeach
                    </tr>
                    @foreach($attributeNames as $attrName)
                        <tr>
                            <th class="sticky right-0 z-10 border border-line bg-surface-secondary p-3 text-right font-medium text-ink-muted">{{ $attrName }}</th>
                            @foreach($products as $product)
                                @php
                                    $pa = $product->productAttributes->first(
                                        fn ($row) => $row->attribute?->name === $attrName
                                    );
                                    $val = $pa?->attributeValue?->value ?? $pa?->value_text;
                                @endphp
                                <td class="border border-line p-3 text-center">{{ $val ?: '—' }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
