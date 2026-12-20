@php
    use App\Modules\Orders\Enums\OrderStatus;
    use App\Support\Helpers\JalaliDate;
    $addr = $order->address;
@endphp

<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold text-ink">سفارش {{ $order->order_number }}</h1>
            <p class="mt-1 text-sm text-ink-muted">
                {{ JalaliDate::format($order->created_at) }}
                · وضعیت فعلی:
                <span class="font-medium text-ink">{{ $order->status->label() }}</span>
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @can('orders.delete')
                <button
                    type="button"
                    class="btn-secondary text-danger"
                    wire:click="deleteOrder"
                    wire:confirm="این سفارش حذف شود؟ موجودی رزرو یا فروخته‌شده به انبار برمی‌گردد."
                    wire:loading.attr="disabled"
                >حذف سفارش</button>
            @endcan
            <a href="{{ route('admin.orders.index') }}" class="btn-secondary">بازگشت به لیست</a>
        </div>
    </div>

    @if (session('status'))
        <div class="border border-line bg-surface px-4 py-3 text-sm">{{ session('status') }}</div>
    @endif
    @if (session('error'))
        <div class="border border-danger/30 bg-danger/10 px-4 py-3 text-sm text-danger">{{ session('error') }}</div>
    @endif

    {{-- ۱. اطلاعات سفارش --}}
    <section class="card-surface overflow-hidden">
        <div class="border-b border-line bg-surface-secondary/60 px-5 py-3">
            <h2 class="text-sm font-semibold text-ink">۱. اطلاعات سفارش</h2>
        </div>
        <div class="grid gap-6 p-5 lg:grid-cols-3">
            <div class="space-y-3 text-sm">
                <h3 class="text-xs font-medium uppercase tracking-wide text-ink-muted">مشتری</h3>
                <div>
                    <div class="font-medium text-ink">{{ $order->user?->name ?: '—' }}</div>
                    <div class="mt-0.5 text-ink-muted" dir="ltr">{{ $order->user?->mobile ?: '—' }}</div>
                    @if($order->user?->email)
                        <div class="text-ink-muted" dir="ltr">{{ $order->user->email }}</div>
                    @endif
                </div>
                @if($addr)
                    <div class="border-t border-line pt-3">
                        <div class="text-xs text-ink-muted mb-1">گیرنده</div>
                        <div class="font-medium">{{ $addr->recipient_name }}</div>
                        <div class="text-ink-muted" dir="ltr">{{ $addr->recipient_mobile }}</div>
                        <div class="mt-1 leading-relaxed text-ink">
                            {{ collect([$addr->province, $addr->city, $addr->address])->filter()->implode('، ') }}
                            @if($addr->postal_code)
                                <span class="text-ink-muted"> · کدپستی {{ $addr->postal_code }}</span>
                            @endif
                        </div>
                    </div>
                @endif
            </div>

            <div class="space-y-3 text-sm">
                <h3 class="text-xs font-medium uppercase tracking-wide text-ink-muted">پرداخت و ارسال</h3>
                <dl class="space-y-2">
                    <div class="flex justify-between gap-3">
                        <dt class="text-ink-muted">روش پرداخت</dt>
                        <dd class="text-left font-medium">{{ $order->payment_method_name ?: '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-ink-muted">نوع</dt>
                        <dd class="text-left">{{ $order->payment_method_type ?: '—' }}</dd>
                    </div>
                    @if($order->payment_reference)
                        <div class="flex justify-between gap-3">
                            <dt class="text-ink-muted">پیگیری پرداخت</dt>
                            <dd class="text-left" dir="ltr">{{ $order->payment_reference }}</dd>
                        </div>
                    @endif
                    @if($order->payment_reported_at)
                        <div class="flex justify-between gap-3">
                            <dt class="text-ink-muted">اعلام پرداخت</dt>
                            <dd class="text-left">{{ JalaliDate::format($order->payment_reported_at) }}</dd>
                        </div>
                    @endif
                    <div class="flex justify-between gap-3 border-t border-line pt-2">
                        <dt class="text-ink-muted">روش ارسال</dt>
                        <dd class="text-left font-medium">{{ $order->shipping_method_name ?: '—' }}</dd>
                    </div>
                    @if($order->shipping_tracking_code)
                        <div class="flex justify-between gap-3">
                            <dt class="text-ink-muted">کد پست</dt>
                            <dd class="text-left" dir="ltr">{{ $order->shipping_tracking_code }}</dd>
                        </div>
                    @endif
                    @if($order->shipping_courier_phone)
                        <div class="flex justify-between gap-3">
                            <dt class="text-ink-muted">تلفن پیک</dt>
                            <dd class="text-left" dir="ltr">{{ $order->shipping_courier_phone }}</dd>
                        </div>
                    @endif
                </dl>
                @if($order->payment_note)
                    <p class="rounded border border-line bg-surface-secondary/40 px-3 py-2 text-xs text-ink-muted">
                        یادداشت مشتری: {{ $order->payment_note }}
                    </p>
                @endif
                @if($order->isAwaitingPaymentReview())
                    <button type="button" class="btn-primary w-full sm:w-auto" wire:click="confirmPayment" wire:confirm="پرداخت این سفارش تأیید شود؟">
                        تأیید پرداخت دستی
                    </button>
                @endif
            </div>

            <div class="space-y-3 text-sm">
                <h3 class="text-xs font-medium uppercase tracking-wide text-ink-muted">مبالغ</h3>
                <dl class="space-y-2">
                    <div class="flex justify-between gap-3">
                        <dt class="text-ink-muted">جمع جزء</dt>
                        <dd>{{ number_format($order->subtotal) }} ریال</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-ink-muted">تخفیف</dt>
                        <dd>{{ number_format($order->discount_amount) }} ریال</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-ink-muted">هزینه ارسال</dt>
                        <dd>{{ number_format($order->shipping_amount) }} ریال</dd>
                    </div>
                    <div class="flex justify-between gap-3 border-t border-line pt-2 text-base font-semibold">
                        <dt>مبلغ نهایی</dt>
                        <dd>{{ number_format($order->total_amount) }} ریال</dd>
                    </div>
                </dl>
                @if($order->coupon_code)
                    <p class="text-xs text-ink-muted">کد تخفیف: <span dir="ltr">{{ $order->coupon_code }}</span></p>
                @endif
                @if($order->notes)
                    <p class="rounded border border-line px-3 py-2 text-xs">{{ $order->notes }}</p>
                @endif
            </div>
        </div>

        @if($order->payments->isNotEmpty())
            <div class="border-t border-line px-5 py-4">
                <h3 class="mb-2 text-xs font-medium text-ink-muted">تراکنش‌های پرداخت</h3>
                <div class="space-y-2 text-sm">
                    @foreach($order->payments as $payment)
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line py-1.5 last:border-0">
                            <span>{{ $payment->gateway }} — {{ $payment->status?->value ?? $payment->status }}</span>
                            <span class="font-medium">{{ number_format($payment->amount) }} ریال</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </section>

    {{-- ۲. آیتم‌ها --}}
    <section class="card-surface overflow-hidden">
        <div class="border-b border-line bg-surface-secondary/60 px-5 py-3 flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-sm font-semibold text-ink">۲. آیتم‌های سفارش</h2>
            <span class="text-xs text-ink-muted">ویرایش برای همه وضعیت‌ها — تعداد، حذف و افزودن</span>
        </div>

        <div class="divide-y divide-line">
            @forelse($order->items as $item)
                <div class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between" wire:key="item-{{ $item->id }}">
                    <div class="min-w-0 flex-1">
                        <div class="font-medium text-ink">{{ $item->product_name }}</div>
                        <div class="mt-0.5 text-xs text-ink-muted">
                            @if($item->variant_name)
                                {{ $item->variant_name }} ·
                            @endif
                            @if($item->product_sku)
                                <span dir="ltr">{{ $item->product_sku }}</span> ·
                            @endif
                            واحد: {{ number_format($item->unit_price) }} ریال
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <div class="inline-flex items-center border border-line">
                            <button
                                type="button"
                                class="px-3 py-1.5 text-sm hover:bg-surface-secondary disabled:opacity-40"
                                wire:click="decreaseItemQty({{ $item->id }})"
                                wire:loading.attr="disabled"
                                title="کم کردن"
                            >−</button>
                            <span class="min-w-[2.5rem] border-x border-line px-2 py-1.5 text-center text-sm font-medium" dir="ltr">
                                {{ $item->quantity }}
                            </span>
                            <button
                                type="button"
                                class="px-3 py-1.5 text-sm hover:bg-surface-secondary disabled:opacity-40"
                                wire:click="increaseItemQty({{ $item->id }})"
                                wire:loading.attr="disabled"
                                title="افزودن"
                            >+</button>
                        </div>
                        <div class="min-w-[7rem] text-left text-sm font-semibold" dir="ltr">
                            {{ number_format($item->total_price) }}
                            <span class="text-xs font-normal text-ink-muted">ریال</span>
                        </div>
                        <button
                            type="button"
                            class="text-xs text-danger hover:underline"
                            wire:click="removeItem({{ $item->id }})"
                            wire:confirm="این آیتم از سفارش حذف شود؟"
                            @disabled($order->items->count() <= 1)
                        >حذف</button>
                    </div>
                </div>
            @empty
                <p class="px-5 py-6 text-sm text-ink-muted">آیتمی ثبت نشده است.</p>
            @endforelse
        </div>

        <div
            class="border-t border-line bg-surface-secondary/30 px-5 py-4 space-y-3"
            wire:key="order-add-product-{{ implode('-', $orderProductIds) ?: 'empty' }}"
            x-data="{
                query: '',
                open: false,
                loading: false,
                items: [],
                activeIndex: -1,
                debounceTimer: null,
                controller: null,
                endpoint: @js($productSuggestUrl),
                exclude: @js($orderProductIds),
                onInput() {
                    clearTimeout(this.debounceTimer);
                    const value = this.query.trim();
                    if (value.length < 2) {
                        this.reset();
                        return;
                    }
                    this.debounceTimer = setTimeout(() => this.fetch(), 180);
                },
                async fetch() {
                    const value = this.query.trim();
                    if (value.length < 2) {
                        this.reset();
                        return;
                    }
                    this.controller?.abort();
                    this.controller = new AbortController();
                    this.loading = true;
                    this.open = true;
                    try {
                        const url = new URL(this.endpoint, window.location.origin);
                        url.searchParams.set('q', value);
                        this.exclude.forEach((id) => url.searchParams.append('exclude[]', id));
                        const response = await fetch(url.toString(), {
                            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            credentials: 'same-origin',
                            signal: this.controller.signal,
                        });
                        if (!response.ok) throw new Error('suggest failed');
                        const data = await response.json();
                        this.items = Array.isArray(data?.items) ? data.items : [];
                        this.activeIndex = this.items.length ? 0 : -1;
                        this.open = true;
                    } catch (error) {
                        if (error?.name !== 'AbortError') {
                            this.items = [];
                            this.activeIndex = -1;
                        }
                    } finally {
                        this.loading = false;
                    }
                },
                move(step) {
                    if (!this.open || !this.items.length) return;
                    const total = this.items.length;
                    this.activeIndex = (this.activeIndex + step + total) % total;
                },
                async addActive() {
                    if (this.activeIndex < 0 || !this.items[this.activeIndex]) return;
                    await this.addProduct(this.items[this.activeIndex]);
                },
                async addProduct(item) {
                    if (!item?.id) return;
                    await $wire.addProduct(item.id);
                    this.exclude = Array.from(new Set([...this.exclude, Number(item.id)]));
                    this.query = '';
                    this.reset();
                },
                reset() {
                    this.items = [];
                    this.activeIndex = -1;
                    this.open = false;
                    this.loading = false;
                },
            }"
            @click.outside="reset()"
        >
            <h3 class="text-sm font-medium text-ink">افزودن محصول</h3>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                <div class="relative flex-1">
                    <label class="label">جستجوی محصول، کد یا SKU</label>
                    <input
                        type="search"
                        class="input"
                        x-model="query"
                        @input="onInput()"
                        @focus="if (items.length) open = true"
                        @keydown.escape="reset()"
                        @keydown.arrow-down.prevent="move(1)"
                        @keydown.arrow-up.prevent="move(-1)"
                        @keydown.enter.prevent="if (activeIndex >= 0) addActive()"
                        placeholder="مثل جستجوی صفحه اصلی — حداقل ۲ حرف…"
                        autocomplete="off"
                    >

                    <div
                        x-cloak
                        x-show="open && (items.length || loading || query.trim().length >= 2)"
                        class="absolute inset-x-0 top-full z-40 mt-1 overflow-hidden border border-line bg-surface shadow-lg"
                    >
                        <template x-if="loading">
                            <div class="px-3 py-2.5 text-sm text-ink-muted">در حال جستجو...</div>
                        </template>

                        <template x-if="!loading && query.trim().length >= 2 && !items.length">
                            <div class="px-3 py-2.5 text-sm text-ink-muted">محصولی پیدا نشد (یا قبلاً در سفارش است).</div>
                        </template>

                        <template x-if="!loading && items.length">
                            <ul class="max-h-72 overflow-y-auto divide-y divide-line text-sm">
                                <template x-for="(item, index) in items" :key="item.id">
                                    <li>
                                        <button
                                            type="button"
                                            class="flex w-full items-center justify-between gap-3 px-3 py-2.5 text-start transition"
                                            :class="activeIndex === index ? 'bg-primary/10 text-primary' : 'hover:bg-surface-secondary'"
                                            @mouseenter="activeIndex = index"
                                            @click="addProduct(item)"
                                        >
                                            <span class="min-w-0">
                                                <span class="block truncate font-medium" x-text="item.name"></span>
                                                <span class="mt-0.5 block text-xs text-ink-muted">
                                                    <span x-show="item.sku" dir="ltr" x-text="item.sku"></span>
                                                    <span x-show="item.sku"> · </span>
                                                    <span x-text="item.price_formatted"></span>
                                                </span>
                                            </span>
                                            <span class="shrink-0 text-xs font-medium text-primary">افزودن</span>
                                        </button>
                                    </li>
                                </template>
                            </ul>
                        </template>
                    </div>
                </div>
                <div class="w-full sm:w-28">
                    <label class="label">تعداد</label>
                    <input type="number" min="1" class="input" wire:model="addQuantity" dir="ltr">
                </div>
            </div>
            <p class="text-xs text-ink-muted">محصولاتی که همین الان در سفارش هستند در نتایج نمی‌آیند.</p>
        </div>
    </section>

    {{-- ۳. وضعیت + تاریخچه --}}
    <section class="card-surface overflow-hidden">
        <div class="border-b border-line bg-surface-secondary/60 px-5 py-3">
            <h2 class="text-sm font-semibold text-ink">۳. وضعیت سفارش</h2>
            <p class="mt-0.5 text-xs text-ink-muted">روی وضعیت بزنید، در صورت نیاز یادداشت بگذارید، سپس ذخیره کنید.</p>
        </div>

        <div class="p-5 space-y-5">
            <div class="overflow-x-auto pb-1">
                <div class="flex min-w-max items-stretch gap-0">
                    @foreach($statuses as $i => $st)
                        @php
                            $isCurrent = $order->status === $st;
                            $isSelected = $newStatus === $st->value;
                            $isPast = $statusReachedIndex >= 0 && $i < $statusReachedIndex
                                && ! in_array($order->status, [OrderStatus::Cancelled, OrderStatus::Refunded], true)
                                && ! in_array($st, [OrderStatus::Cancelled, OrderStatus::Refunded], true);
                            $isTerminal = in_array($st, [OrderStatus::Cancelled, OrderStatus::Refunded], true);
                        @endphp
                        <button
                            type="button"
                            wire:click="selectStatus('{{ $st->value }}')"
                            class="relative flex min-w-[6.5rem] max-w-[8rem] flex-col items-center gap-1.5 border px-2 py-3 text-center transition
                                {{ $isSelected
                                    ? 'z-10 border-primary bg-primary text-white shadow-sm'
                                    : ($isCurrent
                                        ? 'border-primary/40 bg-primary/5 text-primary'
                                        : ($isPast
                                            ? 'border-line bg-surface-secondary text-ink'
                                            : 'border-line bg-surface text-ink-muted hover:border-primary/30 hover:text-ink')) }}
                                {{ $isTerminal && ! $isSelected ? 'opacity-80' : '' }}"
                        >
                            <span class="flex h-6 w-6 items-center justify-center rounded-full text-[10px] font-bold
                                {{ $isSelected ? 'bg-white/20' : 'bg-surface-secondary text-ink-muted' }}">
                                {{ $i + 1 }}
                            </span>
                            <span class="text-[11px] font-medium leading-snug">{{ $st->label() }}</span>
                        </button>
                        @if(! $loop->last)
                            <div class="w-2 shrink-0 self-center border-t border-dashed border-line"></div>
                        @endif
                    @endforeach
                </div>
            </div>

            @if($showTrackingField)
                <div class="max-w-md">
                    <label class="label">کد پیگیری پست</label>
                    <input class="input" wire:model="shippingTrackingCode" dir="ltr" placeholder="کد رهگیری مرسوله">
                    @error('shippingTrackingCode') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>
            @endif

            @if($showCourierPhoneField)
                <div class="max-w-md">
                    <label class="label">شماره تلفن پیک</label>
                    <input class="input" wire:model="shippingCourierPhone" dir="ltr" placeholder="09xxxxxxxxx">
                    @error('shippingCourierPhone') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>
            @endif

            <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                <div class="flex-1 max-w-xl">
                    <label class="label">یادداشت (اختیاری)</label>
                    <input class="input" wire:model="statusNote" placeholder="دلیل یا توضیح تغییر وضعیت">
                </div>
                <button
                    type="button"
                    class="btn-primary"
                    wire:click="updateStatus"
                    wire:loading.attr="disabled"
                    @disabled($newStatus === $order->status->value)
                >
                    ذخیره وضعیت
                </button>
            </div>

            @if($newStatus !== $order->status->value)
                <p class="text-xs text-ink-muted">
                    وضعیت انتخاب‌شده:
                    <span class="font-medium text-ink">{{ OrderStatus::from($newStatus)->label() }}</span>
                    — هنوز ذخیره نشده است.
                </p>
            @endif
        </div>

        <div class="border-t border-line px-5 py-4">
            <h3 class="mb-3 text-sm font-semibold text-ink">تاریخچه</h3>
            <ol class="relative space-y-0 border-r border-line pr-4 mr-2">
                @forelse($order->statusHistories->sortByDesc('created_at') as $history)
                    @php
                        $fromLabel = $history->from_status instanceof OrderStatus
                            ? $history->from_status->label()
                            : (string) $history->from_status;
                        $toLabel = $history->to_status instanceof OrderStatus
                            ? $history->to_status->label()
                            : (string) $history->to_status;
                        $same = $history->from_status === $history->to_status
                            || (string) ($history->from_status?->value ?? $history->from_status)
                                === (string) ($history->to_status?->value ?? $history->to_status);
                    @endphp
                    <li class="relative pb-4 last:pb-0">
                        <span class="absolute -right-[1.15rem] top-1.5 h-2.5 w-2.5 rounded-full border-2 border-primary bg-surface"></span>
                        <div class="text-sm">
                            @if($same)
                                <span class="font-medium text-ink">{{ $history->note ?: 'رویداد' }}</span>
                            @else
                                <span class="text-ink-muted">{{ $fromLabel }}</span>
                                <span class="mx-1 text-ink-muted">→</span>
                                <span class="font-medium text-ink">{{ $toLabel }}</span>
                                @if($history->note)
                                    <span class="text-ink-muted"> — {{ $history->note }}</span>
                                @endif
                            @endif
                        </div>
                        <div class="mt-0.5 text-xs text-ink-muted">
                            {{ JalaliDate::format($history->created_at) }}
                            @if($history->user)
                                · {{ $history->user->name }}
                            @endif
                        </div>
                    </li>
                @empty
                    <li class="text-sm text-ink-muted">تاریخچه‌ای ثبت نشده است.</li>
                @endforelse
            </ol>
        </div>
    </section>
</div>
