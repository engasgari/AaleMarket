@php
    use App\Modules\Inventory\Enums\WarehouseDocumentType;
    use App\Support\Helpers\JalaliDate;
    $editable = $this->isEditable;
@endphp

<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold text-ink">
                @if($document)
                    سند {{ $document->document_number }}
                @else
                    سند انبار جدید
                @endif
            </h1>
            <p class="mt-1 text-sm text-ink-muted">
                @if($typeEnum)
                    {{ $typeEnum->label() }}
                @else
                    ابتدا نوع سند را انتخاب کنید
                @endif
                @if($document)
                    · {{ $document->status->label() }}
                    @if($document->submitted_at)
                        · ثبت: {{ JalaliDate::format($document->submitted_at) }}
                    @endif
                    @if($document->posted_at)
                        · تأیید: {{ JalaliDate::format($document->posted_at) }}
                    @endif
                @endif
            </p>
        </div>
        <a href="{{ route('admin.inventory.documents.index') }}" class="btn-secondary">بازگشت به لیست</a>
    </div>

    @if (session('status'))
        <div class="border border-line bg-surface px-4 py-3 text-sm">{{ session('status') }}</div>
    @endif

    <section class="card-surface overflow-hidden">
        <div class="border-b border-line bg-surface-secondary/60 px-5 py-3">
            <h2 class="text-sm font-semibold text-ink">اطلاعات سند</h2>
        </div>
        <div class="grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <label class="label">نوع سند</label>
                <select class="input" wire:model.live="type" @disabled(! $editable || $document)>
                    <option value="">انتخاب نوع سند…</option>
                    @foreach($types as $t)
                        <option value="{{ $t->value }}">{{ $t->label() }}</option>
                    @endforeach
                </select>
                @error('type') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="label">
                    {{ $typeEnum === WarehouseDocumentType::Transfer ? 'انبار مبدأ' : 'انبار' }}
                </label>
                <select class="input" wire:model="warehouse_id" @disabled(! $editable)>
                    <option value="0">انتخاب انبار</option>
                    @foreach($warehouses as $warehouse)
                        <option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>
                    @endforeach
                </select>
                @error('warehouse_id') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            @if($typeEnum === WarehouseDocumentType::Transfer)
                <div>
                    <label class="label">انبار مقصد</label>
                    <select class="input" wire:model="destination_warehouse_id" @disabled(! $editable)>
                        <option value="">انتخاب انبار مقصد</option>
                        @foreach($warehouses as $warehouse)
                            <option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>
                        @endforeach
                    </select>
                    @error('destination_warehouse_id') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>
            @endif

            <div>
                <label class="label">تاریخ سند (شمسی)</label>
                @if($editable)
                    <div wire:ignore>
                        <input
                            type="text"
                            class="input"
                            data-jdp
                            id="warehouse-doc-date-jalali"
                            placeholder="۱۴۰۴/۰۹/۱۰"
                            autocomplete="off"
                            value="{{ $document_date_jalali }}"
                        >
                    </div>
                @else
                    <input type="text" class="input" value="{{ $document_date_jalali }}" disabled>
                @endif
                @error('document_date_jalali') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                @error('document_date') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="label">شماره مرجع / فاکتور</label>
                <input class="input" wire:model="reference_number" @disabled(! $editable) placeholder="اختیاری">
            </div>

            <div class="sm:col-span-2">
                <label class="label">
                    @if($typeEnum === WarehouseDocumentType::PurchaseIn)
                        تأمین‌کننده
                    @elseif($typeEnum === WarehouseDocumentType::StockOut)
                        گیرنده / طرف حساب
                    @else
                        توضیحات طرفین (اختیاری)
                    @endif
                </label>
                <input class="input" wire:model="supplier_name" @disabled(! $editable) placeholder="اختیاری">
            </div>

            <div class="sm:col-span-2 lg:col-span-3">
                <label class="label">یادداشت</label>
                <input class="input" wire:model="notes" @disabled(! $editable) placeholder="توضیح اختیاری">
            </div>
        </div>
    </section>

    <section class="card-surface relative z-20 overflow-visible">
        <div class="border-b border-line bg-surface-secondary/60 px-5 py-3 flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-sm font-semibold text-ink">اقلام سند</h2>
            <span class="text-xs text-ink-muted">جمع: {{ number_format($this->linesTotal) }} ریال</span>
        </div>

        <div class="divide-y divide-line">
            @forelse($lines as $index => $line)
                <div class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between" wire:key="line-{{ $line['product_id'] }}-{{ $index }}">
                    <div class="min-w-0 flex-1">
                        <div class="font-medium text-ink">{{ $line['product_name'] }}</div>
                        @if($line['product_sku'])
                            <div class="text-xs text-ink-muted" dir="ltr">{{ $line['product_sku'] }}</div>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-end gap-3">
                        <div>
                            <label class="label">تعداد</label>
                            @if($editable)
                                <div class="inline-flex items-center border border-line">
                                    <button type="button" class="px-3 py-1.5 text-sm hover:bg-surface-secondary" wire:click="decreaseQty({{ $index }})">−</button>
                                    <input
                                        type="number"
                                        min="1"
                                        class="w-16 border-x border-line px-2 py-1.5 text-center text-sm"
                                        wire:model.live="lines.{{ $index }}.quantity"
                                        dir="ltr"
                                    >
                                    <button type="button" class="px-3 py-1.5 text-sm hover:bg-surface-secondary" wire:click="increaseQty({{ $index }})">+</button>
                                </div>
                            @else
                                <div class="input w-24 text-center" dir="ltr">{{ $line['quantity'] }}</div>
                            @endif
                        </div>
                        @if($typeEnum === WarehouseDocumentType::PurchaseIn)
                            <div>
                                <label class="label">فی خرید (ریال)</label>
                                <input
                                    type="number"
                                    min="0"
                                    class="input w-36"
                                    wire:model.live="lines.{{ $index }}.unit_cost"
                                    dir="ltr"
                                    @disabled(! $editable)
                                >
                            </div>
                            <div class="min-w-[7rem] text-sm">
                                <div class="label">جمع ردیف</div>
                                <div class="font-semibold py-2" dir="ltr">
                                    {{ number_format((int) $line['quantity'] * (int) $line['unit_cost']) }}
                                </div>
                            </div>
                        @endif
                        @if($editable)
                            <button type="button" class="text-xs text-danger hover:underline mb-2" wire:click="removeLine({{ $index }})">حذف</button>
                        @endif
                    </div>
                </div>
            @empty
                <p class="px-5 py-6 text-sm text-ink-muted">هنوز کالایی اضافه نشده است.</p>
            @endforelse
        </div>

        @if($editable)
            <div
                class="border-t border-line bg-surface-secondary/30 px-5 py-4 space-y-3"
                data-doc-product-search
                wire:key="doc-product-search-{{ implode('-', $excludeProductIds) ?: 'empty' }}"
                x-data="{
                    query: '',
                    open: false,
                    loading: false,
                    items: [],
                    activeIndex: -1,
                    debounceTimer: null,
                    controller: null,
                    panelStyle: {},
                    endpoint: @js($productSuggestUrl),
                    exclude: @js($excludeProductIds),
                    init() {
                        this._reposition = () => { if (this.open) this.updatePanelPosition(); };
                        window.addEventListener('resize', this._reposition);
                        window.addEventListener('scroll', this._reposition, true);
                    },
                    destroy() {
                        window.removeEventListener('resize', this._reposition);
                        window.removeEventListener('scroll', this._reposition, true);
                    },
                    updatePanelPosition() {
                        const el = this.$refs.searchInput;
                        if (!el) return;
                        const r = el.getBoundingClientRect();
                        const gap = 4;
                        const maxHeight = Math.min(320, Math.max(160, window.innerHeight - 24));
                        const spaceBelow = window.innerHeight - r.bottom - gap;
                        const spaceAbove = r.top - gap;
                        const openUp = spaceBelow < 220 && spaceAbove > spaceBelow;
                        if (openUp) {
                            this.panelStyle = {
                                position: 'fixed',
                                left: Math.max(8, r.left) + 'px',
                                width: Math.min(r.width, window.innerWidth - 16) + 'px',
                                bottom: (window.innerHeight - r.top + gap) + 'px',
                                top: 'auto',
                                maxHeight: Math.min(maxHeight, spaceAbove) + 'px',
                                zIndex: 99999,
                            };
                        } else {
                            this.panelStyle = {
                                position: 'fixed',
                                left: Math.max(8, r.left) + 'px',
                                width: Math.min(r.width, window.innerWidth - 16) + 'px',
                                top: (r.bottom + gap) + 'px',
                                bottom: 'auto',
                                maxHeight: Math.min(maxHeight, Math.max(160, spaceBelow)) + 'px',
                                zIndex: 99999,
                            };
                        }
                    },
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
                        this.$nextTick(() => this.updatePanelPosition());
                        try {
                            const url = new URL(this.endpoint, window.location.origin);
                            url.searchParams.set('q', value);
                            url.searchParams.set('admin', '1');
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
                            this.$nextTick(() => this.updatePanelPosition());
                        } catch (error) {
                            if (error?.name !== 'AbortError') {
                                this.items = [];
                                this.activeIndex = -1;
                            }
                        } finally {
                            this.loading = false;
                            this.$nextTick(() => this.updatePanelPosition());
                        }
                    },
                    move(step) {
                        if (!this.open || !this.items.length) return;
                        const total = this.items.length;
                        this.activeIndex = (this.activeIndex + step + total) % total;
                    },
                    async addActive() {
                        if (this.activeIndex < 0 || !this.items[this.activeIndex]) return;
                        await this.selectProduct(this.items[this.activeIndex]);
                    },
                    async selectProduct(item) {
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
            >
                <h3 class="text-sm font-medium text-ink">افزودن کالا</h3>
                <div class="relative max-w-xl">
                    <input
                        type="search"
                        class="input"
                        x-ref="searchInput"
                        x-model="query"
                        @input="onInput()"
                        @focus="if (items.length) { open = true; $nextTick(() => updatePanelPosition()); }"
                        @keydown.escape="reset()"
                        @keydown.arrow-down.prevent="move(1)"
                        @keydown.arrow-up.prevent="move(-1)"
                        @keydown.enter.prevent="if (activeIndex >= 0) addActive()"
                        placeholder="جستجوی محصول، کد یا SKU…"
                        autocomplete="off"
                    >

                    <template x-teleport="body">
                        <div
                            x-cloak
                            x-show="open && (items.length || loading || query.trim().length >= 2)"
                            x-transition
                            :style="panelStyle"
                            data-doc-product-search-panel
                            class="overflow-hidden border border-line bg-surface shadow-2xl"
                            @click.outside="
                                if (!$event.target.closest('[data-doc-product-search]')) reset()
                            "
                        >
                            <template x-if="loading">
                                <div class="px-3 py-2.5 text-sm text-ink-muted">در حال جستجو...</div>
                            </template>

                            <template x-if="!loading && query.trim().length >= 2 && !items.length">
                                <div class="px-3 py-2.5 text-sm text-ink-muted">محصولی پیدا نشد یا قبلاً در سند است.</div>
                            </template>

                            <template x-if="!loading && items.length">
                                <ul class="h-full overflow-y-auto divide-y divide-line text-sm" style="max-height: inherit;">
                                    <template x-for="(item, index) in items" :key="item.id">
                                        <li>
                                            <button
                                                type="button"
                                                class="flex w-full items-center justify-between gap-3 px-3 py-2.5 text-start transition"
                                                :class="activeIndex === index ? 'bg-primary/10 text-primary' : 'hover:bg-surface-secondary'"
                                                @mouseenter="activeIndex = index"
                                                @click="selectProduct(item)"
                                            >
                                                <span class="min-w-0">
                                                    <span class="block truncate font-medium" x-text="item.name"></span>
                                                    <span class="mt-0.5 block text-xs text-ink-muted">
                                                        <span x-show="item.sku" dir="ltr" x-text="item.sku"></span>
                                                        <span x-show="item.sku"> · </span>
                                                        <span x-text="'خرید: ' + Number(item.purchase_price || 0).toLocaleString('en-US') + ' ریال'"></span>
                                                    </span>
                                                </span>
                                                <span class="shrink-0 text-xs font-medium text-primary">انتخاب</span>
                                            </button>
                                        </li>
                                    </template>
                                </ul>
                            </template>
                        </div>
                    </template>
                </div>
                <p class="text-xs text-ink-muted">کالاهایی که همین الان در سند هستند در نتایج نمی‌آیند.</p>
                @error('lines') <p class="text-xs text-danger">{{ $message }}</p> @enderror
            </div>
        @endif
    </section>

    @if($editable)
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            @if($typeEnum === WarehouseDocumentType::PurchaseIn)
                <label class="inline-flex items-center gap-2 text-sm text-ink">
                    <input type="checkbox" class="rounded border-line" wire:model="updatePurchasePrice">
                    به‌روزرسانی قیمت خرید محصول با فی این سند (فقط هنگام تأیید)
                </label>
            @else
                <div></div>
            @endif
            <div class="flex flex-wrap gap-2">
                @if($document)
                    <button type="button" class="btn-ghost text-danger" wire:click="cancel" wire:confirm="این سند لغو شود؟">لغو سند</button>
                @endif
                <button type="button" class="btn-secondary" wire:click="save">ذخیره</button>
                @if(! $document || $document->isDraft())
                    <button type="button" class="btn-primary" wire:click="submit" wire:confirm="سند ثبت شود و منتظر تأیید بماند؟ موجودی هنوز تغییر نمی‌کند.">
                        ثبت سند
                    </button>
                @endif
                @if($this->canApprove)
                    <button type="button" class="btn-primary" wire:click="approve" wire:confirm="تأیید شود و موجودی انبار اعمال شود؟">
                        تأیید و اعمال موجودی
                    </button>
                @endif
            </div>
        </div>
        @if($document?->isSubmitted())
            <p class="text-sm text-amber-700">سند ثبت شده و در انتظار تأیید است. تا قبل از تأیید می‌توانید ویرایش کنید؛ موجودی هنوز تغییر نکرده.</p>
        @endif
    @else
        <div class="card-surface px-5 py-4">
            <p class="text-sm text-ink-muted">
                @if($document?->status?->value === 'cancelled')
                    این سند لغو شده است.
                @else
                    این سند تأیید و روی موجودی اعمال شده است.
                @endif
                @if($document?->poster)
                    · تأیید توسط {{ $document->poster->name }}
                @endif
                @if($document?->type === WarehouseDocumentType::Transfer && $document->destinationWarehouse)
                    · از {{ $document->warehouse?->name }} به {{ $document->destinationWarehouse->name }}
                @endif
            </p>
            @if($document?->canUnapprove())
                <div class="mt-4 flex flex-wrap items-center gap-3">
                    <button
                        type="button"
                        class="btn-secondary"
                        wire:click="unapprove"
                        wire:confirm="تأیید این سند لغو شود؟ موجودی به حالت قبل از تأیید برمی‌گردد و سند برای ویرایش و ثبت دوباره باز می‌شود."
                    >
                        لغو تأیید
                    </button>
                    <p class="text-xs text-ink-muted">بعد از لغو تأیید می‌توانید سند را ویرایش کنید و دوباره ثبت کنید.</p>
                </div>
            @endif
        </div>
    @endif
</div>

