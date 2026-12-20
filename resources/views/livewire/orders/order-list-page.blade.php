<div class="container-store py-8 sm:py-10">
    <div class="flex items-center justify-between gap-3">
        <h1 class="text-xl font-semibold text-primary">سفارش‌های من</h1>
        <a href="{{ route('account.index') }}" class="text-sm text-primary">حساب کاربری</a>
    </div>

    @include('livewire.catalog.partials.flash')

    <div class="mt-5 space-y-2.5">
        @forelse ($orders as $order)
            <article
                wire:key="order-{{ $order->id }}"
                class="rounded-xl border border-line bg-surface px-3 py-2.5 shadow-[0_1px_2px_rgba(16,24,40,0.04)]"
            >
                <div class="flex items-start gap-2">
                    <div class="min-w-0 flex-1 space-y-1.5">
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                            <div class="flex items-center gap-1.5 text-[12px]">
                                <span class="text-ink-muted">وضعیت:</span>
                                @if($order->status)
                                    <span
                                        @class([
                                            'font-medium',
                                            'text-warning' => in_array($order->status->value, ['draft', 'pending_payment'], true),
                                            'text-primary' => in_array($order->status->value, ['payment_review', 'paid', 'processing', 'preparing_shipment', 'shipped'], true),
                                            'text-success' => $order->status->value === 'delivered',
                                            'text-danger' => in_array($order->status->value, ['cancelled', 'refunded'], true),
                                        ])
                                    >
                                        {{ $order->status->label() }}
                                    </span>
                                @else
                                    <span class="text-ink-muted">—</span>
                                @endif
                            </div>
                            <div class="text-[11px] text-ink-muted">
                                {{ \App\Support\Helpers\JalaliDate::format($order->created_at) }}
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-[12px] leading-5">
                            <div class="flex items-center gap-1">
                                <span class="text-ink-muted">شماره سفارش:</span>
                                <span class="font-medium tabular-nums text-ink" dir="ltr">{{ $order->order_number }}</span>
                            </div>
                            <div class="flex items-center gap-1">
                                <span class="text-ink-muted">مبلغ:</span>
                                <span class="font-medium tabular-nums text-ink" dir="ltr">{{ number_format($order->total_amount) }} {{ $currencyLabel }}</span>
                            </div>
                            <div class="flex items-center gap-1">
                                <span class="text-ink-muted">تعداد قلم:</span>
                                <span class="font-medium text-ink">{{ $order->items->count() }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="flex shrink-0 items-center gap-1">
                        @if($order->isResumableCheckout())
                            <a
                                href="{{ route('checkout', ['resume' => $order->id]) }}"
                                class="inline-flex h-8 items-center rounded-lg bg-primary px-2.5 text-[11px] font-medium text-white"
                                title="ادامه خرید"
                            >
                                ادامه
                            </a>
                        @elseif($order->isAwaitingPayment())
                            <a
                                href="{{ route('account.orders.pay', $order) }}"
                                class="inline-flex h-8 items-center rounded-lg bg-primary px-2.5 text-[11px] font-medium text-white"
                                title="پرداخت"
                            >
                                پرداخت
                            </a>
                        @endif

                        <a
                            href="{{ route('account.orders.show', $order) }}"
                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-line text-ink-muted transition-colors hover:border-primary/30 hover:bg-primary/5 hover:text-primary"
                            aria-label="جزئیات سفارش"
                            title="جزئیات"
                        >
                            <i class="fa-regular fa-eye text-[13px]" aria-hidden="true"></i>
                        </a>

                        <button
                            type="button"
                            wire:click="hideOrder({{ $order->id }})"
                            wire:confirm="این سفارش فقط از لیست شما حذف می‌شود و در پنل مدیریت باقی می‌ماند. ادامه؟"
                            wire:loading.attr="disabled"
                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-line text-ink-muted transition-colors hover:border-danger/30 hover:bg-danger/5 hover:text-danger"
                            aria-label="حذف از لیست من"
                            title="حذف"
                        >
                            <i class="fa-regular fa-trash-can text-[13px]" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
            </article>
        @empty
            <p class="rounded-xl border border-dashed border-line px-4 py-8 text-center text-sm text-ink-muted">
                هنوز سفارشی ثبت نکرده‌اید.
            </p>
        @endforelse
    </div>

    <div class="mt-5">{{ $orders->links() }}</div>
</div>
