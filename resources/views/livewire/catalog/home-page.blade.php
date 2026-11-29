<div>
    <section class="border-b border-line bg-surface-secondary py-5 sm:py-6">
        <div class="container-store">
            <div class="mb-4 flex items-end justify-between gap-3">
                <div>
                    <p class="text-lg font-semibold tracking-tight text-primary sm:text-xl">آله مارکت</p>
                    <p class="mt-0.5 text-sm text-ink-muted">پیشنهادهای محصول و دسته‌بندی</p>
                </div>
            </div>

            <div
                class="home-banner relative overflow-hidden border border-line bg-primary-dark text-white"
                x-data="{
                    active: 0,
                    count: {{ max(count($bannerSlides), 1) }},
                    timer: null,
                    next() { this.active = (this.active + 1) % this.count },
                    prev() { this.active = (this.active - 1 + this.count) % this.count },
                    go(i) { this.active = i },
                    start() {
                        this.stop()
                        if (this.count < 2) return
                        this.timer = setInterval(() => this.next(), 5000)
                    },
                    stop() {
                        if (this.timer) { clearInterval(this.timer); this.timer = null }
                    }
                }"
                x-init="start()"
                @mouseenter="stop()"
                @mouseleave="start()"
            >
                <div class="relative h-[14.5rem] sm:h-[17.5rem] lg:h-[19rem]">
                    @foreach($bannerSlides as $index => $slide)
                        <article
                            wire:key="home-banner-{{ $index }}"
                            class="absolute inset-0 grid transition-opacity duration-500 ease-out sm:grid-cols-[1.15fr_0.85fr]"
                            x-show="active === {{ $index }}"
                            x-transition:enter="transition ease-out duration-500"
                            x-transition:enter-start="opacity-0"
                            x-transition:enter-end="opacity-100"
                            x-transition:leave="transition ease-in duration-300"
                            x-transition:leave-start="opacity-100"
                            x-transition:leave-end="opacity-0"
                            @if($index !== 0) style="display: none" @endif
                        >
                            <div class="relative z-10 flex flex-col justify-center gap-3 px-5 py-5 sm:px-8 sm:py-7">
                                <p class="text-xs font-medium text-white/70">{{ $slide['eyebrow'] }}</p>
                                <h1 class="text-xl font-semibold leading-8 sm:text-2xl">{{ $slide['title'] }}</h1>
                                <p class="max-w-xl text-sm leading-7 text-white/80 line-clamp-2">{{ $slide['subtitle'] }}</p>
                                @if(! empty($slide['price_label']))
                                    <p class="text-sm font-semibold text-white" dir="ltr">{{ $slide['price_label'] }}</p>
                                @endif
                                <div class="pt-1">
                                    <a href="{{ $slide['url'] }}" class="btn-primary bg-white text-primary hover:bg-white/90">
                                        {{ $slide['cta'] }}
                                    </a>
                                </div>
                            </div>

                            <div class="home-banner__media relative hidden overflow-hidden sm:block">
                                @if(! empty($slide['image']))
                                    <img
                                        src="{{ $slide['image'] }}"
                                        alt="{{ $slide['title'] }}"
                                        class="absolute inset-0 h-full w-full object-contain p-6"
                                        @if($index === 0) fetchpriority="high" @else loading="lazy" @endif
                                    >
                                @else
                                    <div class="absolute inset-0 bg-gradient-to-br from-primary-light to-primary-dark"></div>
                                @endif
                                <div class="pointer-events-none absolute inset-0 bg-gradient-to-l from-transparent via-transparent to-primary-dark/40"></div>
                            </div>
                        </article>
                    @endforeach
                </div>

                @if(count($bannerSlides) > 1)
                    <div class="absolute inset-x-0 bottom-3 z-20 flex items-center justify-center gap-2">
                        @foreach($bannerSlides as $index => $slide)
                            <button
                                type="button"
                                class="h-2 w-2 rounded-full transition"
                                :class="active === {{ $index }} ? 'bg-white scale-110' : 'bg-white/40 hover:bg-white/70'"
                                @click="go({{ $index }})"
                                aria-label="اسلاید {{ $index + 1 }}"
                            ></button>
                        @endforeach
                    </div>

                    <button
                        type="button"
                        class="absolute start-2 top-1/2 z-20 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-full border border-white/25 bg-primary-dark/50 text-white backdrop-blur-sm transition hover:bg-primary-dark/80"
                        @click="prev()"
                        aria-label="اسلاید قبلی"
                    >
                        <i class="fa-solid fa-chevron-right text-xs" aria-hidden="true"></i>
                    </button>
                    <button
                        type="button"
                        class="absolute end-2 top-1/2 z-20 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-full border border-white/25 bg-primary-dark/50 text-white backdrop-blur-sm transition hover:bg-primary-dark/80"
                        @click="next()"
                        aria-label="اسلاید بعدی"
                    >
                        <i class="fa-solid fa-chevron-left text-xs" aria-hidden="true"></i>
                    </button>
                @endif
            </div>
        </div>
    </section>

    @include('livewire.catalog.partials.flash')

    <section class="container-store py-12 sm:py-14">
        @if($featuredCategories->isEmpty())
            <div class="flex flex-col items-start justify-between gap-6 sm:flex-row sm:items-center">
                <div class="sm:text-right">
                    <h2 class="text-xl font-semibold text-ink">دسته‌بندی‌های ویژه</h2>
                </div>
                <p class="text-sm text-ink-muted">هنوز دسته‌بندی فعالی ثبت نشده است.</p>
            </div>
        @else
            <div class="flex flex-wrap items-center justify-start gap-x-10 gap-y-5 sm:gap-x-14">
                <div class="shrink-0">
                    <h2 class="text-xl font-semibold text-ink">دسته‌بندی‌های ویژه</h2>
                    <p class="mt-1 text-sm text-ink-muted">انتخاب سریع دسته</p>
                </div>

                <nav class="flex flex-wrap items-start gap-x-6 gap-y-5 sm:gap-x-8" aria-label="دسته‌بندی‌های ویژه">
                    @foreach($featuredCategories as $category)
                        @php
                            $sampleProduct = $category->products->first();
                            $sampleImage = $sampleProduct?->mainImageUrl();
                        @endphp

                        <a
                            href="{{ route('categories.show', $category) }}"
                            wire:key="featured-category-{{ $category->id }}"
                            class="group flex w-[4.5rem] flex-col items-center gap-2 text-center transition-colors"
                        >
                            <span class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-2xl border border-line bg-surface-secondary p-1.5 transition-transform group-hover:scale-105">
                                @if($sampleImage)
                                    <img
                                        src="{{ $sampleImage }}"
                                        alt="{{ $sampleProduct->name }}"
                                        class="h-full w-full object-contain"
                                        loading="lazy"
                                    >
                                @else
                                    <span class="text-[10px] text-ink-muted">بدون تصویر</span>
                                @endif
                            </span>
                            <span class="line-clamp-2 min-h-8 text-[11px] leading-4 text-ink-muted transition-colors group-hover:text-ink">
                                {{ $category->name }}
                            </span>
                        </a>
                    @endforeach
                </nav>
            </div>
        @endif
    </section>

    <section class="border-t border-line bg-surface-secondary">
        <div class="container-store py-14">
            <div class="mb-10 text-center">
                <h2 class="text-xl font-semibold text-ink">محصولات ویژه</h2>
                <p class="mt-2 text-sm text-ink-muted">سه محصول اصلی آله مارکت برای خانه و کسب‌وکار هوشمند</p>
            </div>
            @if($featuredProducts->isEmpty())
                <div class="card-surface mx-auto max-w-xl px-6 py-12 text-center text-sm text-ink-muted">
                    هنوز محصول ویژه‌ای برای نمایش وجود ندارد.
                </div>
            @else
                <div class="mx-auto grid max-w-5xl grid-cols-1 justify-items-stretch gap-6 sm:grid-cols-3">
                    @foreach($featuredProducts as $product)
                        <x-featured-product-card
                            :product="$product"
                            :show-quick-add="true"
                            :cart-qty="$cartQuantities[$product->id] ?? 0"
                        />
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <section class="container-store py-14">
        <div class="mb-8 flex items-end justify-between gap-4">
            <div>
                <h2 class="text-xl font-semibold text-ink">جدیدترین محصولات</h2>
            </div>
            <a href="{{ route('products.index') }}" class="text-sm text-primary">مشاهده همه</a>
        </div>
        @if($newProducts->isEmpty())
            <div class="card-surface px-6 py-12 text-center text-sm text-ink-muted">
                هنوز محصولی ثبت نشده است.
            </div>
        @else
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach($newProducts as $product)
                    <x-product-card
                        :product="$product"
                        :show-quick-add="true"
                        :cart-qty="$cartQuantities[$product->id] ?? 0"
                    />
                @endforeach
            </div>
        @endif
    </section>

    <section class="border-t border-line bg-surface-secondary">
        <div class="container-store py-14">
            <div class="mb-8">
                <h2 class="text-xl font-semibold text-ink">پرفروش‌ها</h2>
                <p class="mt-1 text-sm text-ink-muted">بر اساس آخرین ثبت‌ها (به‌زودی بر اساس فروش واقعی)</p>
            </div>
            @if($bestSellers->isEmpty())
                <div class="card-surface px-6 py-12 text-center text-sm text-ink-muted">
                    داده فروش هنوز در دسترس نیست.
                </div>
            @else
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach($bestSellers as $product)
                        <x-product-card :product="$product" />
                    @endforeach
                </div>
            @endif
        </div>
    </section>
</div>