@php
    // Hard guarantee if Livewire prop is stale (e.g. wire:navigate edge cases).
    $routeName = request()->route()?->getName();
    $hideSideDock = $hideSideDock
        || in_array($routeName, ['cart.index', 'checkout', 'payments.zarinpal.callback'], true)
        || ($routeName !== null && str_starts_with($routeName, 'payments.'))
        || request()->is('cart', 'checkout', 'payments/*');
@endphp
<div
    class="relative"
    @unless($hideSideDock)
        x-data="{
            expanded: {{ $count > 0 ? 'true' : 'false' }},
            toggle() { this.expanded = ! this.expanded },
            expand() { this.expanded = true },
            collapse() { this.expanded = false },
        }"
        @open-mini-cart.window="expand()"
        @close-mini-cart.window="collapse()"
        @keydown.escape.window="if (expanded) collapse()"
    @endunless
>
    <button
        type="button"
        @unless($hideSideDock)
            @click="toggle()"
            :aria-expanded="expanded.toString()"
            aria-controls="cart-side-dock"
        @else
            onclick="window.location='{{ route('cart.index') }}'"
        @endunless
        class="inline-flex min-w-11 flex-col items-center justify-center gap-0.5 rounded-md px-1.5 py-1 text-ink transition-all duration-150 hover:bg-primary/10 hover:text-primary hover:ring-1 hover:ring-primary/25"
        wire:key="cart-badge-{{ $count }}"
        aria-label="سبد خرید"
        title="سبد خرید"
    >
        <i class="fa-solid fa-cart-shopping text-xl" aria-hidden="true"></i>
        <span class="text-[11px] font-semibold leading-none text-black tabular-nums">
            {{ $count > 99 ? '99+' : $count }}
        </span>
    </button>

    @unless($hideSideDock)
        <template x-teleport="body">
            <aside
                id="cart-side-dock"
                @if($count === 0) x-show="expanded" x-cloak @endif
                class="cart-dock"
                :class="expanded ? '' : 'cart-dock--collapsed'"
                role="complementary"
                aria-label="سبد خرید"
                @click.outside="
                    if (! expanded) return;
                    if ($event.target.closest('[aria-controls=cart-side-dock]')) return;
                    collapse();
                "
            >
                <button
                    type="button"
                    class="cart-dock__tab"
                    x-show="! expanded"
                    x-cloak
                    @click="expand()"
                    aria-label="باز کردن سبد خرید"
                    title="سبد خرید"
                >
                    <i class="fa-solid fa-cart-shopping text-base text-primary" aria-hidden="true"></i>
                    @if($count > 0)
                        <span class="text-[10px] font-bold leading-none text-danger tabular-nums">{{ $count > 99 ? '99+' : $count }}</span>
                    @endif
                    <i class="fa-solid fa-chevron-left text-[10px] text-ink-muted rtl:rotate-180" aria-hidden="true"></i>
                </button>

                <div class="cart-dock__panel" x-show="expanded" x-cloak>
                    <div class="flex items-start justify-between gap-2 border-b border-line px-3 py-3">
                        <div class="min-w-0">
                            <div class="text-sm font-semibold text-ink">سبد خرید</div>
                            <div class="mt-0.5 text-[11px] text-ink-muted">
                                @if($count > 0)
                                    {{ $count }} قلم در سبد
                                @else
                                    سبد خرید خالی است
                                @endif
                            </div>
                        </div>
                        <button
                            type="button"
                            class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-surface-secondary text-ink transition hover:bg-line"
                            @click="collapse()"
                            aria-label="بستن سبد خرید"
                            title="بستن"
                        >
                            <i class="fa-solid fa-chevron-right text-xs rtl:rotate-180" aria-hidden="true"></i>
                        </button>
                    </div>

                    <div class="min-h-0 flex-1 overflow-y-auto px-3 py-2">
                        @forelse($items as $item)
                            @php
                                $product = $item->product;
                                $imageUrl = $product?->mainImageUrl();
                                $name = $product?->name ?? 'محصول';
                                if ($item->productVariant) {
                                    $name .= ' ('.$item->productVariant->name.')';
                                }
                            @endphp
                            <div
                                wire:key="mini-cart-{{ $item->id }}"
                                class="flex gap-2 border-b border-line py-2.5 last:border-b-0"
                            >
                                @if($product)
                                    <a href="{{ route('products.show', $product) }}" class="shrink-0">
                                        @if($imageUrl)
                                            <img src="{{ $imageUrl }}" alt="" class="h-12 w-12 rounded-md border border-line object-contain bg-surface-secondary p-1">
                                        @else
                                            <div class="flex h-12 w-12 items-center justify-center rounded-md border border-line bg-surface-secondary text-[10px] text-ink-muted">—</div>
                                        @endif
                                    </a>
                                @endif
                                <div class="min-w-0 flex-1">
                                    @if($product)
                                        <a href="{{ route('products.show', $product) }}" class="line-clamp-2 text-xs font-medium leading-snug text-ink hover:text-primary">
                                            {{ $name }}
                                        </a>
                                    @else
                                        <div class="line-clamp-2 text-xs font-medium text-ink">{{ $name }}</div>
                                    @endif
                                    <div class="mt-0.5 text-[11px] text-ink-muted">
                                        {{ number_format((int) $item->unit_price) }} {{ $currencyLabel }}
                                    </div>
                                    <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                        <input
                                            type="number"
                                            min="1"
                                            value="{{ $item->quantity }}"
                                            wire:change="updateQty({{ $item->id }}, Number($event.target.value) || 1)"
                                            class="w-12 rounded-md border border-line px-1.5 py-1 text-xs tabular-nums"
                                            aria-label="تعداد"
                                        >
                                        <span class="text-xs font-semibold text-ink tabular-nums">
                                            {{ number_format($item->lineTotal()) }}
                                        </span>
                                        <button
                                            type="button"
                                            wire:click="remove({{ $item->id }})"
                                            class="ms-auto inline-flex h-7 w-7 items-center justify-center rounded-md text-danger hover:bg-danger/10"
                                            aria-label="حذف"
                                            title="حذف"
                                        >
                                            <i class="fa-solid fa-trash-can text-xs" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="rounded-md border border-dashed border-line bg-surface-secondary/60 px-3 py-8 text-center">
                                <p class="text-xs text-ink-muted">سبد خرید خالی است</p>
                                <a href="{{ route('products.index') }}" class="btn-secondary mt-4 inline-flex !px-3 !py-2 text-xs" @click="collapse()">
                                    مشاهده محصولات
                                </a>
                            </div>
                        @endforelse
                    </div>

                    @if($count > 0)
                        <div class="border-t border-line bg-surface-secondary/50 px-3 py-3">
                            <div class="flex items-end justify-between gap-2">
                                <div>
                                    <div class="text-[11px] text-ink-muted">جمع جزء</div>
                                    <div class="text-base font-semibold text-ink tabular-nums">
                                        {{ number_format($subtotal) }}
                                        <span class="text-xs font-medium text-ink-muted">{{ $currencyLabel }}</span>
                                    </div>
                                </div>
                                <a
                                    href="{{ route('cart.index') }}"
                                    class="text-[11px] font-semibold text-primary hover:underline"
                                    @click="collapse()"
                                >
                                    مشاهده سبد
                                </a>
                            </div>

                            <button
                                type="button"
                                wire:click="proceedToCheckout"
                                class="btn-primary mt-3 w-full !px-3 !py-2.5 text-xs"
                            >
                                ادامه پرداخت
                            </button>
                        </div>
                    @endif
                </div>
            </aside>
        </template>
    @endunless
</div>
