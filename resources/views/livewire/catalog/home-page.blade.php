<div>
    <section class="border-b border-line bg-surface-secondary py-5 sm:py-6">
        <div class="container-store">
            <div
                class="home-banner relative overflow-hidden text-white shadow-sm"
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
                        this.timer = setInterval(() => this.next(), 5500)
                    },
                    stop() {
                        if (this.timer) { clearInterval(this.timer); this.timer = null }
                    }
                }"
                x-init="start()"
                @mouseenter="stop()"
                @mouseleave="start()"
            >
                <div class="relative h-[15rem] sm:h-[18rem] lg:h-[19.5rem]">
                    @foreach($bannerSlides as $index => $slide)
                        @php
                            $theme = $slide['theme'];
                            $patternClass = 'home-banner__pattern--'.$theme['pattern'];
                        @endphp
                        <article
                            wire:key="home-banner-{{ $index }}"
                            class="absolute inset-0 overflow-hidden"
                            style="{{ $index !== 0 ? 'display:none;' : '' }} background: linear-gradient(135deg, {{ $theme['from'] }} 0%, {{ $theme['to'] }} 100%);"
                            x-show="active === {{ $index }}"
                            x-transition:enter="transition ease-out duration-500"
                            x-transition:enter-start="opacity-0"
                            x-transition:enter-end="opacity-100"
                            x-transition:leave="transition ease-in duration-300"
                            x-transition:leave-start="opacity-100"
                            x-transition:leave-end="opacity-0"
                        >
                            <div class="home-banner__glow" style="background: radial-gradient(circle at 80% 20%, {{ $theme['soft'] }}, transparent 55%);"></div>
                            <div class="home-banner__pattern {{ $patternClass }}" style="--banner-accent: {{ $theme['accent'] }}"></div>

                            <div class="relative z-10 grid h-full sm:grid-cols-[1.2fr_0.8fr]">
                                <div class="flex flex-col justify-center gap-3 px-5 py-5 sm:py-7 sm:pe-8 sm:ps-14">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span
                                            class="inline-flex items-center rounded-md px-2.5 py-1 text-[11px] font-semibold"
                                            style="background: {{ $theme['soft'] }}; color: {{ $theme['accent'] }};"
                                        >
                                            {{ $theme['badge'] }}
                                        </span>
                                        <span class="text-xs font-medium text-white/70">{{ $slide['eyebrow'] }}</span>
                                    </div>

                                    <h1 class="max-w-xl text-xl font-semibold leading-8 sm:text-2xl lg:text-[1.7rem]">
                                        {{ $slide['title'] }}
                                    </h1>
                                    <p class="max-w-lg text-sm leading-7 text-white/80 line-clamp-2">{{ $slide['subtitle'] }}</p>

                                    <div class="mt-1 flex flex-wrap items-center gap-3">
                                        <a
                                            href="{{ $slide['url'] }}"
                                            class="inline-flex items-center rounded-md px-4 py-2.5 text-sm font-semibold transition hover:brightness-110"
                                            style="background: {{ $theme['accent'] }}; color: {{ $theme['from'] }};"
                                        >
                                            {{ $slide['cta'] }}
                                        </a>
                                        @if(! empty($slide['price_label']))
                                            <span
                                                class="rounded-md border px-3 py-2 text-sm font-semibold"
                                                style="border-color: {{ $theme['accent'] }}55; color: {{ $theme['accent'] }};"
                                                dir="ltr"
                                            >
                                                {{ $slide['price_label'] }}
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                <div class="home-banner__media relative hidden min-h-0 min-w-0 items-center justify-center p-4 sm:flex sm:p-6">
                                    @if(! empty($slide['image']))
                                        <div class="home-banner__product-glow" aria-hidden="true"></div>
                                        <img
                                            src="{{ $slide['image'] }}?v=3"
                                            alt="{{ $slide['title'] }}"
                                            class="relative z-10 h-[90%] w-[88%] object-contain"
                                            @if($index === 0) fetchpriority="high" @else loading="lazy" @endif
                                        >
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                @if(count($bannerSlides) > 1)
                    <div class="absolute inset-x-0 bottom-3 z-20 flex items-center justify-center gap-2 px-14">
                        @foreach($bannerSlides as $index => $slide)
                            <button
                                type="button"
                                class="h-2.5 w-2.5 rounded-full border border-white/30 transition"
                                :class="active === {{ $index }} ? 'bg-white scale-110' : 'bg-white/25 hover:bg-white/55'"
                                @click="go({{ $index }})"
                                aria-label="اسلاید {{ $index + 1 }}"
                            ></button>
                        @endforeach
                    </div>

                    <button
                        type="button"
                        class="absolute start-3 bottom-3 top-auto z-20 flex h-9 w-9 items-center justify-center rounded-full border border-white/25 bg-black/25 text-white backdrop-blur-sm transition hover:bg-black/40"
                        @click="prev()"
                        aria-label="اسلاید قبلی"
                    >
                        <i class="fa-solid fa-chevron-right text-xs" aria-hidden="true"></i>
                    </button>
                    <button
                        type="button"
                        class="absolute end-3 bottom-3 top-auto z-20 flex h-9 w-9 items-center justify-center rounded-full border border-white/25 bg-black/25 text-white backdrop-blur-sm transition hover:bg-black/40"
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
                            $categoryImage = $category->imageUrl() ?: $sampleProduct?->mainImageUrl();
                        @endphp

                        <a
                            href="{{ filled($category->slug) ? url('/categories/'.$category->slug) : route('products.index') }}"
                            wire:key="featured-category-{{ $category->id }}"
                            class="group flex w-[5.5rem] flex-col items-center gap-2 text-center transition-colors sm:w-24"
                        >
                            <span class="relative block h-[5.5rem] w-full shrink-0 overflow-hidden rounded-2xl border border-line bg-white transition-transform group-hover:scale-105 sm:h-24">
                                @if($categoryImage)
                                    <img
                                        src="{{ $categoryImage }}"
                                        alt="{{ $category->name }}"
                                        class="absolute inset-0 h-full w-full object-cover"
                                        loading="lazy"
                                    >
                                @else
                                    <span class="flex h-full items-center justify-center text-[10px] text-ink-muted">بدون تصویر</span>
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
                <x-product-carousel item-width="16rem">
                    @foreach($featuredProducts as $product)
                        <div class="product-carousel__item" wire:key="home-featured-{{ $product->id }}-{{ $cartQuantities[$product->id] ?? 0 }}">
                            <x-featured-product-card
                                :product="$product"
                                :show-quick-add="true"
                                :cart-qty="$cartQuantities[$product->id] ?? 0"
                            />
                        </div>
                    @endforeach
                </x-product-carousel>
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
            <x-product-carousel>
                @foreach($newProducts as $product)
                    <div class="product-carousel__item" wire:key="home-new-{{ $product->id }}-{{ $cartQuantities[$product->id] ?? 0 }}">
                        <x-product-card
                            :product="$product"
                            :show-quick-add="true"
                            :cart-qty="$cartQuantities[$product->id] ?? 0"
                        />
                    </div>
                @endforeach
            </x-product-carousel>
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
                <x-product-carousel>
                    @foreach($bestSellers as $product)
                        <div class="product-carousel__item">
                            <x-product-card :product="$product" />
                        </div>
                    @endforeach
                </x-product-carousel>
            @endif
        </div>
    </section>
</div>