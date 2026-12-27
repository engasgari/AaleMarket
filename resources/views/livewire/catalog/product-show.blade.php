@php
    use App\Support\Helpers\JalaliDate;
    use App\Support\Helpers\Money;
    $galleryItems = $gallery->isNotEmpty()
        ? $gallery
        : collect([(object) ['path' => $product->main_image_path, 'alt' => $product->name]]);
    $activeImage = $galleryItems[$galleryIndex] ?? $galleryItems->first();
    $activeSrc = $activeImage
        ? (str_starts_with((string) ($activeImage->path ?? ''), 'http')
            ? $activeImage->path
            : ($activeImage->path ? '/storage/'.ltrim($activeImage->path, '/') : $product->mainImageUrl()))
        : $product->mainImageUrl();
@endphp

<div class="bg-surface-secondary/60 pb-28 md:pb-16" x-data>
    @include('livewire.catalog.partials.flash')

    <div class="border-b border-line bg-surface">
        <div class="container-store py-3 text-xs text-ink-muted">
            <nav class="flex flex-wrap items-center gap-1.5">
                <a href="{{ route('home') }}" class="hover:text-primary">فروشگاه آله</a>
                <span>/</span>
                @if($primaryCategory)
                    @if(filled($primaryCategory->slug))
                        <a href="{{ url('/categories/'.$primaryCategory->slug) }}" class="hover:text-primary">{{ $primaryCategory->name }}</a>
                    @else
                        <span>{{ $primaryCategory->name }}</span>
                    @endif
                    <span>/</span>
                @endif
                <span class="text-ink">{{ $product->name }}</span>
            </nav>
        </div>
    </div>

    <div class="container-store pt-6">
        {{-- Digikala-like: gallery | info | sticky buy box --}}
        <div class="product-show-layout">
            {{-- Gallery (smaller) --}}
            @php
                $galleryUrls = $galleryItems->map(function ($image) use ($product) {
                    $path = (string) ($image->path ?? '');
                    if ($path === '') {
                        return $product->mainImageUrl();
                    }
                    if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
                        return $path;
                    }

                    return '/storage/'.ltrim($path, '/');
                })->filter()->values()->all();
            @endphp
            <section
                class="card-surface bg-surface p-3 lg:sticky lg:top-24 lg:self-start"
                x-data="{
                    images: @js($galleryUrls),
                    index: {{ (int) $galleryIndex }},
                    open: false,
                    zooming: false,
                    originX: 50,
                    originY: 50,
                    get current() { return this.images[this.index] || null; },
                    get total() { return this.images.length; },
                    openAlbum(i = null) {
                        if (!this.total) return;
                        if (i !== null) this.index = i;
                        this.open = true;
                        this.zooming = false;
                        document.documentElement.classList.add('overflow-hidden');
                    },
                    closeAlbum() {
                        this.open = false;
                        this.zooming = false;
                        document.documentElement.classList.remove('overflow-hidden');
                    },
                    next() {
                        if (this.total < 2) return;
                        this.index = (this.index + 1) % this.total;
                    },
                    prev() {
                        if (this.total < 2) return;
                        this.index = (this.index - 1 + this.total) % this.total;
                    },
                    onMove(e) {
                        const rect = e.currentTarget.getBoundingClientRect();
                        if (rect.width <= 0 || rect.height <= 0) return;
                        this.originX = Math.min(100, Math.max(0, ((e.clientX - rect.left) / rect.width) * 100));
                        this.originY = Math.min(100, Math.max(0, ((e.clientY - rect.top) / rect.height) * 100));
                    },
                }"
                x-on:keydown.escape.window="if (open) closeAlbum()"
                x-on:keydown.arrow-right.window="if (open) prev()"
                x-on:keydown.arrow-left.window="if (open) next()"
            >
                <div
                    class="product-show-gallery-frame relative w-full overflow-hidden bg-surface-secondary"
                    :class="current ? 'cursor-zoom-in' : ''"
                    @mouseenter="zooming = true"
                    @mouseleave="zooming = false"
                    @mousemove="onMove($event)"
                    @click="openAlbum(index)"
                >
                    <template x-if="current">
                        <img
                            :src="current"
                            alt="{{ $product->name }}"
                            class="pointer-events-none absolute inset-0 h-full w-full select-none object-contain p-4"
                            :style="zooming
                                ? `transform: scale(2.1); transform-origin: ${originX}% ${originY}%; transition: transform 60ms linear;`
                                : 'transform: scale(1); transform-origin: center center; transition: transform 180ms ease;'"
                            draggable="false"
                        >
                    </template>
                    <template x-if="!current">
                        <div class="flex h-full items-center justify-center text-sm text-ink-muted">بدون تصویر</div>
                    </template>
                </div>

                <template x-teleport="body">
                    <div
                        x-show="open"
                        x-cloak
                        x-transition.opacity.duration.200ms
                        class="fixed inset-0 z-[80] flex items-center justify-center bg-ink/50 p-3 sm:p-6"
                        style="backdrop-filter: blur(14px); -webkit-backdrop-filter: blur(14px);"
                        @click="closeAlbum()"
                        role="dialog"
                        aria-modal="true"
                        aria-label="آلبوم تصاویر محصول"
                    >
                        <div
                            class="relative z-10 flex w-full max-w-2xl flex-col items-center"
                            @click.stop
                        >
                            <div class="mb-3 flex w-full items-center justify-between gap-3 text-sm text-surface">
                                <button type="button" class="rounded-md bg-surface px-3 py-1.5 text-ink" @click="closeAlbum()">بستن</button>
                                <span class="tabular-nums" x-text="total ? ((index + 1) + ' / ' + total) : ''"></span>
                            </div>

                            <div class="relative w-full max-w-xl">
                                <div class="flex h-[36vh] w-full items-center justify-center overflow-hidden rounded-md bg-surface px-3 py-3 sm:px-5 sm:py-4">
                                    <img
                                        :src="current"
                                        alt="{{ $product->name }}"
                                        class="h-full w-full object-contain"
                                        draggable="false"
                                    >
                                </div>

                                <div class="mt-3 flex w-full items-center justify-between gap-3">
                                    <button
                                        type="button"
                                        class="flex h-16 w-16 shrink-0 items-center justify-center rounded-full bg-danger text-3xl font-bold text-white shadow-lg hover:brightness-110 disabled:opacity-40"
                                        @click="next()"
                                        :disabled="total < 2"
                                        aria-label="تصویر بعدی"
                                    >‹</button>
                                    <button
                                        type="button"
                                        class="flex h-16 w-16 shrink-0 items-center justify-center rounded-full bg-danger text-3xl font-bold text-white shadow-lg hover:brightness-110 disabled:opacity-40"
                                        @click="prev()"
                                        :disabled="total < 2"
                                        aria-label="تصویر قبلی"
                                    >›</button>
                                </div>
                            </div>

                            <template x-if="total > 1">
                                <div class="mt-4 flex max-w-full gap-2 overflow-x-auto pb-1">
                                    <template x-for="(src, i) in images" :key="'album-thumb-' + i">
                                        <button
                                            type="button"
                                            class="h-16 w-16 shrink-0 overflow-hidden rounded border bg-surface transition"
                                            :class="i === index ? 'border-primary ring-1 ring-primary/40' : 'border-line'"
                                            @click="index = i"
                                        >
                                            <img :src="src" alt="" class="h-full w-full object-contain p-1">
                                        </button>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>

                @if($galleryItems->count() > 1)
                    <div class="mt-3 flex gap-2 overflow-x-auto pb-1">
                        @foreach($galleryItems as $idx => $image)
                            @php
                                $thumb = str_starts_with((string) ($image->path ?? ''), 'http')
                                    ? $image->path
                                    : ($image->path ? '/storage/'.ltrim($image->path, '/') : null);
                            @endphp
                            <button
                                type="button"
                                wire:click="setGalleryIndex({{ $idx }})"
                                @click="index = {{ $idx }}"
                                class="h-14 w-14 shrink-0 overflow-hidden border bg-surface-secondary transition {{ $galleryIndex === $idx ? 'border-primary ring-1 ring-primary/30' : 'border-line hover:border-primary/40' }}"
                            >
                                @if($thumb)
                                    <img src="{{ $thumb }}" alt="" class="h-full w-full object-contain p-1">
                                @endif
                            </button>
                        @endforeach
                    </div>
                @endif

                <div class="mt-4 flex flex-wrap gap-2">
                    <button type="button" wire:click="toggleCompare" class="btn-ghost px-2 py-1.5 text-xs">
                        {{ $inCompare ? 'حذف از مقایسه' : 'افزودن به مقایسه' }}
                    </button>
                    @if($compareCount > 0)
                        <a href="{{ route('products.compare') }}" class="btn-secondary px-2 py-1.5 text-xs">
                            مقایسه ({{ $compareCount }})
                        </a>
                    @endif
                </div>
            </section>

            {{-- Product info --}}
            <section class="space-y-5">
                <div class="card-surface bg-surface p-5">
                    @if($product->brand)
                        <a href="{{ route('products.index', ['brand' => $product->brand->id]) }}" class="text-sm text-primary hover:underline">
                            {{ $product->brand->name }}
                        </a>
                    @endif
                    <h1 class="mt-2 text-xl font-semibold leading-8 text-ink sm:text-2xl">{{ $product->name }}</h1>

                    <div class="mt-3 flex flex-wrap items-center gap-4 text-sm">
                        <div class="flex items-center gap-1.5">
                            <span class="font-semibold text-warning tabular-nums">{{ $avgRating > 0 ? number_format($avgRating, 1) : '—' }}</span>
                            <span class="text-warning">★</span>
                            <button type="button" @click="$dispatch('product-tab', 'reviews')" class="text-ink-muted hover:text-primary">
                                از {{ number_format($reviewsCount) }} امتیاز
                            </button>
                        </div>
                        <button type="button" @click="$dispatch('product-tab', 'questions')" class="text-ink-muted hover:text-primary">
                            {{ number_format($product->approvedQuestions->count()) }} پرسش
                        </button>
                        <span class="text-xs text-ink-muted" dir="ltr">کد: {{ $product->sku }}</span>
                    </div>

                    @if($product->short_description)
                        <p class="mt-4 text-sm leading-7 text-ink-muted">{{ $product->short_description }}</p>
                    @endif

                    @if($specs->isNotEmpty())
                        <ul class="mt-5 space-y-2 border-t border-line pt-4 text-sm">
                            @foreach($specs->take(6) as $spec)
                                <li class="flex gap-2">
                                    <span class="text-ink-muted">{{ $spec['name'] }}:</span>
                                    <span class="font-medium text-ink">{{ $spec['value'] }}</span>
                                </li>
                            @endforeach
                            @if($specs->count() > 6)
                                <li>
                                    <button type="button" @click="$dispatch('product-tab', 'specs')" class="text-primary hover:underline">مشاهده همه مشخصات</button>
                                </li>
                            @endif
                        </ul>
                    @endif
                </div>

                @if($alsoBought->isNotEmpty())
                    <div class="card-surface bg-surface p-5">
                        <h2 class="text-base font-semibold text-ink">خریداران این کالا، این‌ها را هم خریده‌اند</h2>
                        <p class="mt-1 text-xs text-ink-muted">بر اساس سفارش‌های واقعی فروشگاه</p>

                        <div class="mt-4 flex flex-wrap items-stretch gap-3">
                            <label class="flex w-36 flex-col items-center gap-2 rounded-md border border-primary/40 bg-primary/5 p-3 text-center">
                                <span class="text-[10px] text-primary">این کالا</span>
                                @if($product->mainImageUrl())
                                    <img src="{{ $product->mainImageUrl() }}" alt="" class="h-16 w-16 object-contain">
                                @endif
                                <span class="line-clamp-2 text-xs text-ink">{{ $product->name }}</span>
                                <span class="text-xs font-semibold">{{ Money::format($this->displayPrice) }}</span>
                            </label>

                            @foreach($alsoBought as $pair)
                                <div class="flex items-center text-ink-muted">+</div>
                                <label class="flex w-36 cursor-pointer flex-col items-center gap-2 rounded-md border border-line p-3 text-center transition hover:border-primary/40 {{ in_array($pair->id, $buyTogetherIds, true) ? 'border-primary bg-primary/5' : '' }}">
                                    <input
                                        type="checkbox"
                                        class="rounded border-line text-primary focus:ring-primary"
                                        wire:click="toggleBuyTogether({{ $pair->id }})"
                                        @checked(in_array($pair->id, $buyTogetherIds, true))
                                    >
                                    @if($pair->mainImageUrl())
                                        <img src="{{ $pair->mainImageUrl() }}" alt="" class="h-16 w-16 object-contain">
                                    @endif
                                    <a href="{{ route('products.show', $pair) }}" class="line-clamp-2 text-xs text-ink hover:text-primary" wire:navigate>{{ $pair->name }}</a>
                                    <span class="text-xs font-semibold">{{ Money::format($pair->finalPrice()) }}</span>
                                </label>
                            @endforeach
                        </div>

                        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-line pt-4">
                            <div class="text-sm">
                                <span class="text-ink-muted">جمع انتخاب‌شده:</span>
                                <span class="font-semibold text-ink">{{ Money::format($buyTogetherTotal) }}</span>
                            </div>
                            <button type="button" wire:click="addBuyTogether" class="btn-primary" wire:loading.attr="disabled">
                                افزودن همه به سبد
                            </button>
                        </div>
                    </div>
                @endif
            </section>

            {{-- Sticky buy box --}}
            <aside class="card-surface h-fit bg-surface p-5 lg:sticky lg:top-24">
                <div class="rounded-md bg-surface-secondary/80 p-3">
                    @if($this->discountPercent)
                        <span class="mb-2 inline-flex rounded bg-danger/10 px-2 py-0.5 text-xs font-semibold text-danger">
                            {{ $this->discountPercent }}٪ تخفیف
                        </span>
                    @endif
                    <x-price :amount="$this->displayPrice" :compare="$this->listPrice !== $this->displayPrice ? $this->listPrice : null" class="text-lg" />
                </div>

                <p class="mt-4 text-sm {{ $available > 0 ? 'text-success' : 'text-danger' }}">
                    {{ $available > 0 ? 'موجود در انبار آله' : 'ناموجود' }}
                    @if($available > 0 && $available <= 5)
                        <span class="text-warning"> (تنها {{ $available }} عدد)</span>
                    @endif
                </p>

                <ul class="mt-4 space-y-2 text-xs leading-6 text-ink-muted">
                    <li class="flex gap-2"><span class="text-primary">✓</span> گارانتی اصالت و سلامت فیزیکی کالا</li>
                    <li class="flex gap-2"><span class="text-primary">✓</span> ارسال سریع از انبار مرکزی</li>
                    <li class="flex gap-2"><span class="text-primary">✓</span> امکان بازگشت طبق قوانین فروشگاه</li>
                </ul>

                @if($product->variants->isNotEmpty())
                    <div class="mt-4">
                        <label class="label">انتخاب مدل</label>
                        <select wire:model.live="variantId" class="input">
                            @foreach($product->variants as $variant)
                                <option value="{{ $variant->id }}">{{ $variant->name ?: $variant->sku }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="mt-4">
                    <label class="label" for="quantity">تعداد</label>
                    <div class="flex items-center gap-2">
                        <button type="button" class="btn-secondary px-3" wire:click="$set('quantity', {{ max(1, $quantity - 1) }})" @disabled($quantity <= 1)>−</button>
                        <input id="quantity" type="number" min="1" wire:model="quantity" class="input text-center" dir="ltr">
                        <button type="button" class="btn-secondary px-3" wire:click="$set('quantity', {{ $quantity + 1 }})">+</button>
                    </div>
                    @error('quantity') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                    @if($cartQty > 0)
                        <p class="mt-2 text-xs text-primary" wire:key="buybox-cart-qty-{{ $cartQty }}">
                            <span class="font-semibold tabular-nums">{{ $cartQty }}</span>
                            عدد از این کالا در سبد شماست
                        </p>
                    @endif
                </div>

                <button type="button" wire:click="addToCart" class="btn-primary mt-5 w-full hidden md:inline-flex" @disabled($available < 1) wire:loading.attr="disabled">
                    افزودن به سبد خرید
                </button>
                <a href="{{ route('cart.index') }}" class="btn-secondary mt-2 w-full hidden md:inline-flex">مشاهده سبد</a>
            </aside>
        </div>

        {{-- Mobile sticky buy bar (above bottom tab nav) --}}
        <div class="mobile-buy-bar md:hidden" role="region" aria-label="خرید سریع">
            <div class="min-w-0">
                <p class="text-[11px] text-ink-muted">قیمت آله</p>
                <div class="truncate text-sm font-semibold text-ink">
                    <x-price :amount="$this->displayPrice" :compare="$this->listPrice !== $this->displayPrice ? $this->listPrice : null" />
                </div>
            </div>
            <button
                type="button"
                wire:click="addToCart"
                class="btn-primary shrink-0 px-5"
                @disabled($available < 1)
                wire:loading.attr="disabled"
            >
                افزودن به سبد
            </button>
        </div>

        {{-- Tabs: description / specs / reviews / Q&A --}}
        <section
            id="product-tabs"
            class="mt-8 card-surface overflow-hidden bg-surface"
            x-data="{ tab: @js($activeTab) }"
            @product-tab.window="tab = $event.detail; $el.scrollIntoView({ behavior: 'smooth', block: 'start' })"
        >
            <div class="flex flex-wrap gap-1 border-b border-line px-2 pt-2 sm:px-4">
                @foreach([
                    'description' => 'نقد و بررسی',
                    'specs' => 'مشخصات',
                    'reviews' => 'دیدگاه‌ها ('.$reviewsCount.')',
                    'questions' => 'پرسش‌ها ('.$product->approvedQuestions->count().')',
                ] as $key => $label)
                    <button
                        type="button"
                        @click="tab = '{{ $key }}'"
                        :class="tab === '{{ $key }}' ? 'border-primary font-semibold text-primary' : 'border-transparent text-ink-muted hover:text-ink'"
                        class="border-b-2 px-3 py-3 text-sm transition"
                    >
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            <div class="p-5 sm:p-6">
                <div x-show="tab === 'description'" x-cloak>
                    <h2 class="text-lg font-semibold text-ink">نقد و بررسی تخصصی</h2>
                    <div class="prose-store mt-4 max-w-none text-sm leading-8 text-ink-muted whitespace-pre-line">
                        {{ $product->description ?: 'توضیحات تکمیلی به‌زودی اضافه می‌شود.' }}
                    </div>
                </div>

                <div x-show="tab === 'specs'" x-cloak>
                    <h2 class="text-lg font-semibold text-ink">مشخصات فنی</h2>
                    @if($specs->isEmpty())
                        <p class="mt-4 text-sm text-ink-muted">مشخصات فنی ثبت نشده است.</p>
                    @else
                        <div class="mt-4 overflow-hidden rounded-md border border-line">
                            <table class="w-full text-sm">
                                <tbody>
                                    @foreach($specs as $i => $spec)
                                        <tr class="{{ $i % 2 === 0 ? 'bg-surface-secondary/50' : 'bg-surface' }}">
                                            <th class="w-40 px-4 py-3 text-right font-medium text-ink-muted sm:w-56">{{ $spec['name'] }}</th>
                                            <td class="px-4 py-3 text-ink">{{ $spec['value'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                <div x-show="tab === 'reviews'" x-cloak>
                    <div class="grid gap-8 lg:grid-cols-2">
                        <div>
                            <div class="text-center">
                                <div class="text-4xl font-semibold text-ink tabular-nums">{{ $avgRating > 0 ? number_format($avgRating, 1) : '—' }}</div>
                                <div class="mt-1 text-warning text-lg">★★★★★</div>
                                <p class="mt-1 text-xs text-ink-muted">از مجموع {{ number_format($reviewsCount) }} امتیاز</p>
                            </div>
                            <div class="mt-5 space-y-2">
                                @foreach($ratingBuckets as $star => $count)
                                    @php $pct = $reviewsCount > 0 ? round(($count / $reviewsCount) * 100) : 0; @endphp
                                    <div class="flex items-center gap-2 text-xs">
                                        <span class="w-8 text-ink-muted">{{ $star }} ★</span>
                                        <div class="h-1.5 flex-1 overflow-hidden rounded bg-line">
                                            <div class="h-full bg-warning" style="width: {{ $pct }}%"></div>
                                        </div>
                                        <span class="w-8 text-left text-ink-muted tabular-nums">{{ $count }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <h3 class="font-semibold text-ink">ثبت دیدگاه</h3>
                            <form wire:submit="submitReview" class="mt-3 space-y-3">
                                <div class="grid gap-3 sm:grid-cols-2">
                                    <div>
                                        <label class="label">نام</label>
                                        <input type="text" wire:model="reviewAuthor" class="input">
                                        @error('reviewAuthor') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                                    </div>
                                    <div>
                                        <label class="label">امتیاز</label>
                                        <select wire:model="reviewRating" class="input">
                                            @for($i = 5; $i >= 1; $i--)
                                                <option value="{{ $i }}">{{ $i }} از ۵</option>
                                            @endfor
                                        </select>
                                    </div>
                                </div>
                                <div>
                                    <label class="label">عنوان (اختیاری)</label>
                                    <input type="text" wire:model="reviewTitle" class="input">
                                </div>
                                <div>
                                    <label class="label">متن دیدگاه</label>
                                    <textarea wire:model="reviewBody" rows="4" class="input"></textarea>
                                    @error('reviewBody') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                                </div>
                                <button type="submit" class="btn-primary">ثبت دیدگاه</button>
                            </form>

                            <div class="mt-8 space-y-4">
                                @forelse($product->approvedReviews as $review)
                                    <article class="rounded-md border border-line p-4">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <div>
                                                <p class="font-medium text-ink">{{ $review->author_name }}</p>
                                                @if($review->title)
                                                    <p class="text-sm text-ink">{{ $review->title }}</p>
                                                @endif
                                            </div>
                                            <div class="text-left">
                                                <span class="text-warning">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</span>
                                                <p class="text-[11px] text-ink-muted">{{ JalaliDate::format($review->created_at) }}</p>
                                            </div>
                                        </div>
                                        <p class="mt-3 text-sm leading-7 text-ink-muted whitespace-pre-line">{{ $review->body }}</p>
                                    </article>
                                @empty
                                    <p class="text-sm text-ink-muted">هنوز دیدگاهی ثبت نشده است.</p>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>

                <div x-show="tab === 'questions'" x-cloak>
                    <div class="grid gap-8 lg:grid-cols-2">
                        <div>
                            <h3 class="font-semibold text-ink">پرسش خود را مطرح کنید</h3>
                            <form wire:submit="submitQuestion" class="mt-3 space-y-3">
                                <div>
                                    <label class="label">نام</label>
                                    <input type="text" wire:model="questionAuthor" class="input">
                                    @error('questionAuthor') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="label">متن پرسش</label>
                                    <textarea wire:model="questionText" rows="4" class="input"></textarea>
                                    @error('questionText') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                                </div>
                                <button type="submit" class="btn-primary">ثبت پرسش</button>
                            </form>
                        </div>
                        <div class="space-y-4">
                            @forelse($product->approvedQuestions as $qa)
                                <article class="rounded-md border border-line p-4">
                                    <p class="text-sm font-medium text-ink">{{ $qa->author_name }}</p>
                                    <p class="mt-2 text-sm leading-7 text-ink">؟ {{ $qa->question }}</p>
                                    @if($qa->answer)
                                        <div class="mt-3 rounded-md bg-surface-secondary p-3 text-sm leading-7 text-ink-muted">
                                            <span class="font-medium text-primary">پاسخ فروشگاه:</span>
                                            <p class="mt-1 whitespace-pre-line">{{ $qa->answer }}</p>
                                        </div>
                                    @else
                                        <p class="mt-2 text-xs text-ink-muted">در انتظار پاسخ فروشگاه…</p>
                                    @endif
                                    <p class="mt-2 text-[11px] text-ink-muted">{{ JalaliDate::format($qa->created_at) }}</p>
                                </article>
                            @empty
                                <p class="text-sm text-ink-muted">هنوز پرسشی ثبت نشده است.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Smart AI recommendations --}}
        @if($smart->isNotEmpty())
            <section class="mt-10">
                <div class="mb-4 flex items-end justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-semibold text-ink">پیشنهاد هوشمند آله</h2>
                        <p class="mt-1 text-sm text-ink-muted">بر اساس شباهت کاربری، هم‌خرید واقعی، برند، قیمت و مکمل‌ها — نه فقط دسته</p>
                    </div>
                </div>
                <x-product-carousel>
                    @foreach($smart as $item)
                        <div class="product-carousel__item">
                            <x-product-card
                                :product="$item"
                                :show-quick-add="true"
                                :cart-qty="$cartQuantities[$item->id] ?? 0"
                            />
                            @if(!empty($item->ai_reasons))
                                <p class="mt-2 line-clamp-2 px-1 text-[11px] leading-5 text-ink-muted">
                                    {{ implode(' · ', $item->ai_reasons) }}
                                </p>
                            @endif
                        </div>
                    @endforeach
                </x-product-carousel>
            </section>
        @endif

        {{-- Related --}}
        @if($related->isNotEmpty())
            <section class="mt-10">
                <h2 class="mb-4 text-lg font-semibold text-ink">محصولات مرتبط</h2>
                <x-product-carousel>
                    @foreach($related as $item)
                        <div class="product-carousel__item">
                            <x-product-card
                                :product="$item"
                                :show-quick-add="true"
                                :cart-qty="$cartQuantities[$item->id] ?? 0"
                            />
                        </div>
                    @endforeach
                </x-product-carousel>
            </section>
        @endif

        {{-- Similar --}}
        @if($similar->isNotEmpty())
            <section class="mt-10">
                <h2 class="mb-4 text-lg font-semibold text-ink">کالاهای مشابه</h2>
                <x-product-carousel>
                    @foreach($similar as $item)
                        <div class="product-carousel__item">
                            <x-product-card
                                :product="$item"
                                :show-quick-add="true"
                                :cart-qty="$cartQuantities[$item->id] ?? 0"
                            />
                        </div>
                    @endforeach
                </x-product-carousel>
            </section>
        @endif
    </div>

    @push('meta')
        <script type="application/ld+json">
            {!! json_encode([
                '@context' => 'https://schema.org',
                '@type' => 'Product',
                'name' => $product->name,
                'sku' => $product->sku,
                'description' => $product->short_description,
                'image' => $product->mainImageUrl(),
                'brand' => $product->brand ? ['@type' => 'Brand', 'name' => $product->brand->name] : null,
                'aggregateRating' => $reviewsCount > 0 ? [
                    '@type' => 'AggregateRating',
                    'ratingValue' => $avgRating,
                    'reviewCount' => $reviewsCount,
                ] : null,
                'offers' => [
                    '@type' => 'Offer',
                    'priceCurrency' => 'IRR',
                    'price' => $this->displayPrice,
                    'availability' => $available > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                ],
            ], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) !!}
        </script>
    @endpush
</div>
