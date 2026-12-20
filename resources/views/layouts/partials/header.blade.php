<header class="storefront-header border-b border-line bg-surface sticky top-0 z-40">
    <div class="container-store">
        <div class="flex h-14 items-center justify-between gap-4 md:h-16">
            <a href="{{ route('home') }}" class="flex items-center gap-2 shrink-0" wire:navigate>
                <span class="text-lg font-semibold tracking-tight text-primary md:text-xl">آله مارکت</span>
                <span class="hidden sm:inline text-xs text-ink-muted">AALE Market</span>
            </a>

            @php
                $navCategories = app(\App\Modules\Catalog\Services\CatalogQueryService::class)->navCategories();
            @endphp

            <div class="hidden md:flex flex-1 max-w-3xl items-center gap-3 mx-6">
                <div
                    class="relative shrink-0"
                    x-data="{
                        open: false,
                        active: {{ $navCategories->first()?->id ?? 'null' }},
                        select(id) { this.active = id }
                    }"
                    @keydown.escape.window="open = false"
                    @account-menu-open.window="open = false"
                    @click.outside="open = false"
                >
                    <button
                        type="button"
                        class="inline-flex min-w-11 flex-col items-center justify-center gap-0.5 rounded-md px-2 py-1 text-ink transition-all duration-150 hover:bg-primary/10 hover:text-primary hover:ring-1 hover:ring-primary/25"
                        @click="open = ! open; if (open) $dispatch('category-menu-open')"
                        :aria-expanded="open.toString()"
                        aria-haspopup="menu"
                        aria-controls="category-menu"
                        aria-label="دسته‌بندی‌ها"
                        title="دسته‌بندی‌ها"
                    >
                        <i class="fa-solid fa-list text-xl" aria-hidden="true"></i>
                        <span class="text-[11px] font-semibold leading-none text-ink-muted">دسته</span>
                    </button>

                    <div
                        id="category-menu"
                        x-cloak
                        x-show="open"
                        x-transition:enter="transition ease-out duration-150"
                        x-transition:enter-start="opacity-0 translate-y-1 scale-[0.98]"
                        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                        x-transition:leave="transition ease-in duration-100"
                        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                        x-transition:leave-end="opacity-0 translate-y-1 scale-[0.98]"
                        class="absolute top-full z-50 mt-3 overflow-hidden rounded-xl border border-line bg-surface shadow-lg"
                        style="right: 0; left: auto; width: min(64rem, 74vw); min-width: min(74vw, 42rem);"
                        role="menu"
                        aria-label="منوی دسته‌بندی‌ها"
                    >
                        <div class="flex items-center justify-between gap-3 border-b border-line bg-surface-secondary px-4 py-3">
                            <div class="flex items-center gap-2.5">
                                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary/10 text-primary">
                                    <i class="fa-solid fa-layer-group text-sm" aria-hidden="true"></i>
                                </span>
                                <div>
                                    <p class="text-sm font-semibold text-ink">دسته‌بندی‌ها</p>
                                    <p class="text-[11px] text-ink-muted">روی هر دسته کلیک کنید تا زیر‌دسته‌ها و محصولات را ببینید</p>
                                </div>
                            </div>
                            <a href="{{ route('categories.index') }}" class="hidden shrink-0 text-xs font-medium text-primary hover:underline sm:inline" @click="open = false">همه دسته‌ها</a>
                        </div>

                        @if($navCategories->isEmpty())
                            <p class="px-4 py-10 text-center text-sm text-ink-muted">دسته‌بندی فعالی وجود ندارد.</p>
                        @else
                            <div class="grid h-[min(32rem,78vh)]" style="grid-template-columns: 18rem minmax(0, 1fr);">
                                <div class="space-y-1 overflow-y-auto border-b border-line bg-surface-secondary/70 p-2 sm:border-b-0 sm:border-e">
                                    @foreach($navCategories as $category)
                                        <button
                                            type="button"
                                            class="flex w-full items-center gap-3 rounded-xl px-2.5 py-2.5 text-right transition"
                                            :class="active === {{ $category->id }} ? 'bg-surface text-primary shadow-sm ring-1 ring-primary/20' : 'text-ink hover:bg-surface/80'"
                                            @click="select({{ $category->id }})"
                                            @mouseenter="select({{ $category->id }})"
                                            :aria-pressed="(active === {{ $category->id }}).toString()"
                                        >
                                            <span class="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-line bg-surface text-primary" :class="active === {{ $category->id }} ? 'border-primary/30 bg-primary/5' : ''">
                                                @if($category->imageUrl())
                                                    <img src="{{ $category->imageUrl() }}" alt="" class="h-full w-full object-contain p-1">
                                                @else
                                                    <i class="fa-solid {{ $category->menuIcon() }}" aria-hidden="true"></i>
                                                @endif
                                            </span>
                                            <span class="min-w-0 flex-1">
                                                <span class="block truncate text-sm font-medium leading-5">{{ $category->name }}</span>
                                                <span class="mt-0.5 block text-[10px] text-ink-muted">{{ $category->children->count() }} زیر‌دسته · {{ $category->products->count() }} محصول</span>
                                            </span>
                                            <i class="fa-solid fa-chevron-left text-[10px] opacity-50" aria-hidden="true"></i>
                                        </button>
                                    @endforeach
                                </div>

                                <div class="min-w-0 overflow-y-auto p-3 sm:p-4">
                                    @foreach($navCategories as $category)
                                        <div x-show="active === {{ $category->id }}" style="display: none;">
                                            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                                                <div>
                                                    <p class="text-sm font-semibold text-ink">{{ $category->name }}</p>
                                                    <p class="text-[11px] text-ink-muted">زیر‌دسته‌ها و محصولات این دسته</p>
                                                </div>
                                                <a href="{{ route('categories.show', $category) }}" class="inline-flex items-center gap-1.5 rounded-lg bg-primary px-3 py-1.5 text-xs font-medium text-white transition hover:bg-primary-dark" @click="open = false">
                                                    مشاهده دسته
                                                    <i class="fa-solid fa-arrow-left text-[10px]" aria-hidden="true"></i>
                                                </a>
                                            </div>

                                            @if($category->children->isNotEmpty())
                                                <div class="mb-4">
                                                    <p class="mb-2 text-[11px] font-semibold tracking-wide text-ink-muted">زیر‌دسته‌ها</p>
                                                    <div class="grid grid-cols-2 gap-2 md:grid-cols-3 xl:grid-cols-4">
                                                        @foreach($category->children as $child)
                                                            <a href="{{ route('categories.show', $child) }}" class="flex items-center gap-2 rounded-xl border border-line bg-surface px-2.5 py-2 text-xs text-ink transition hover:border-primary/30 hover:bg-primary/5 hover:text-primary" @click="open = false">
                                                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-surface text-primary">
                                                                    <i class="fa-solid {{ $child->menuIcon() }} text-sm" aria-hidden="true"></i>
                                                                </span>
                                                                <span class="min-w-0 truncate font-medium">{{ $child->name }}</span>
                                                            </a>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            @endif

                                            <div>
                                                <p class="mb-2 text-[11px] font-semibold tracking-wide text-ink-muted">محصولات</p>
                                                @if($category->products->isEmpty())
                                                    <p class="rounded-xl border border-dashed border-line px-3 py-6 text-center text-xs text-ink-muted">محصولی در این دسته ثبت نشده است.</p>
                                                @else
                                                    <div class="grid grid-cols-2 gap-2 md:grid-cols-3 xl:grid-cols-4">
                                                        @foreach($category->products as $product)
                                                            <a href="{{ route('products.show', $product) }}" class="group flex min-w-0 items-center gap-2 overflow-hidden rounded-xl border border-line bg-surface px-2.5 py-2 transition hover:border-primary/30 hover:bg-primary/5" @click="open = false">
                                                                <span class="flex h-8 w-8 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-surface-secondary text-primary">
                                                                    @if($product->mainImageUrl())
                                                                        <img src="{{ $product->mainImageUrl() }}" alt="" class="h-6 w-6 object-contain" loading="lazy">
                                                                    @else
                                                                        <i class="fa-solid fa-box text-sm" aria-hidden="true"></i>
                                                                    @endif
                                                                </span>
                                                                <span class="min-w-0 flex-1">
                                                                    <span class="block line-clamp-2 text-xs font-medium leading-5 text-ink">{{ $product->name }}</span>
                                                                </span>
                                                            </a>
                                                        @endforeach
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                @include('layouts.partials.search-form')
            </div>

            {{-- Desktop / tablet actions. On phones these live in the bottom tab bar. --}}
            <nav class="hidden items-center gap-1 sm:gap-2 md:flex">

                <div
                    class="relative"
                    x-data="{ open: false }"
                    @keydown.escape.window="open = false"
                    @category-menu-open.window="open = false"
                >
                    <button
                        type="button"
                        class="inline-flex min-w-11 flex-col items-center justify-center gap-0.5 rounded-md px-1.5 py-1 text-ink transition-all duration-150 hover:bg-primary/10 hover:text-primary hover:ring-1 hover:ring-primary/25"
                        @click="open = ! open; if (open) $dispatch('account-menu-open')"
                        :aria-expanded="open.toString()"
                        aria-haspopup="menu"
                        aria-controls="account-menu"
                        aria-label="{{ auth()->check() ? 'حساب کاربری' : 'ورود' }}"
                        title="{{ auth()->check() ? 'حساب کاربری' : 'ورود' }}"
                    >
                        <i class="fa-solid fa-user text-xl" aria-hidden="true"></i>
                        <span class="text-[11px] font-semibold leading-none text-ink-muted">
                            {{ auth()->check() ? 'حساب' : 'ورود' }}
                        </span>
                    </button>

                    <div
                        id="account-menu"
                        x-cloak
                        x-show="open"
                        x-transition:enter="transition ease-out duration-150"
                        x-transition:enter-start="opacity-0 translate-y-1"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        x-transition:leave="transition ease-in duration-100"
                        x-transition:leave-start="opacity-100 translate-y-0"
                        x-transition:leave-end="opacity-0 translate-y-1"
                        @click.outside="open = false"
                        class="absolute top-full z-50 mt-3 w-56 overflow-hidden rounded-lg border border-line bg-surface shadow-lg end-0"
                        role="menu"
                        aria-label="منوی حساب کاربری"
                    >
                        @auth
                            <div class="border-b border-line bg-surface-secondary px-3.5 py-3">
                                <p class="truncate text-sm font-semibold text-ink">{{ auth()->user()->name }}</p>
                                @if(auth()->user()->mobile)
                                    <p class="mt-0.5 truncate text-xs text-ink-muted" dir="ltr">{{ auth()->user()->mobile }}</p>
                                @endif
                            </div>
                            <div class="py-1.5">
                                <a href="{{ route('account.index') }}" class="flex items-center gap-2.5 px-3.5 py-2.5 text-sm text-ink transition hover:bg-primary/10 hover:text-primary" role="menuitem" @click="open = false">
                                    <i class="fa-solid fa-house-user w-4 text-center text-ink-muted" aria-hidden="true"></i>
                                    حساب کاربری
                                </a>
                                <a href="{{ route('account.profile') }}" class="flex items-center gap-2.5 px-3.5 py-2.5 text-sm text-ink transition hover:bg-primary/10 hover:text-primary" role="menuitem" @click="open = false">
                                    <i class="fa-solid fa-user-pen w-4 text-center text-ink-muted" aria-hidden="true"></i>
                                    پروفایل
                                </a>
                                <a href="{{ route('account.orders.index') }}" class="flex items-center gap-2.5 px-3.5 py-2.5 text-sm text-ink transition hover:bg-primary/10 hover:text-primary" role="menuitem" @click="open = false">
                                    <i class="fa-solid fa-box w-4 text-center text-ink-muted" aria-hidden="true"></i>
                                    سفارش‌های من
                                </a>
                                <a href="{{ route('account.addresses.index') }}" class="flex items-center gap-2.5 px-3.5 py-2.5 text-sm text-ink transition hover:bg-primary/10 hover:text-primary" role="menuitem" @click="open = false">
                                    <i class="fa-solid fa-location-dot w-4 text-center text-ink-muted" aria-hidden="true"></i>
                                    آدرس‌ها
                                </a>
                                @if(auth()->user()->isAdmin() || auth()->user()->roles()->exists())
                                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 px-3.5 py-2.5 text-sm text-ink transition hover:bg-primary/10 hover:text-primary" role="menuitem" @click="open = false">
                                        <i class="fa-solid fa-gauge-high w-4 text-center text-ink-muted" aria-hidden="true"></i>
                                        پنل مدیریت
                                    </a>
                                @endif
                            </div>
                            <div class="border-t border-line py-1.5">
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="flex w-full items-center gap-2.5 px-3.5 py-2.5 text-sm text-danger transition hover:bg-danger/10"
                                        role="menuitem"
                                    >
                                        <i class="fa-solid fa-right-from-bracket w-4 text-center" aria-hidden="true"></i>
                                        خروج
                                    </button>
                                </form>
                            </div>
                        @else
                            <div class="py-1.5">
                                <a href="{{ route('login') }}" class="flex items-center gap-2.5 px-3.5 py-2.5 text-sm text-ink transition hover:bg-primary/10 hover:text-primary" role="menuitem" @click="open = false">
                                    <i class="fa-solid fa-right-to-bracket w-4 text-center text-ink-muted" aria-hidden="true"></i>
                                    ورود
                                </a>
                                <a href="{{ route('register') }}" class="flex items-center gap-2.5 px-3.5 py-2.5 text-sm text-ink transition hover:bg-primary/10 hover:text-primary" role="menuitem" @click="open = false">
                                    <i class="fa-solid fa-user-plus w-4 text-center text-ink-muted" aria-hidden="true"></i>
                                    ثبت‌نام
                                </a>
                            </div>
                        @endauth
                    </div>
                </div>

                {{-- Remount per route; pass hide flag explicitly (path-based is() is unreliable behind nginx/FPM). --}}
                @php
                    $cartBadgeRoute = request()->route()?->getName();
                    $hideCartSideDock = in_array($cartBadgeRoute, ['cart.index', 'checkout', 'payments.zarinpal.callback'], true)
                        || ($cartBadgeRoute !== null && str_starts_with($cartBadgeRoute, 'payments.'));
                @endphp
                <livewire:cart-badge
                    :hide-side-dock="$hideCartSideDock"
                    wire:key="storefront-cart-badge-{{ auth()->id() ?? 'guest' }}-{{ $cartBadgeRoute ?? 'page' }}"
                />
            </nav>
        </div>

        {{-- Digikala-like mobile search row --}}
        <div class="pb-3 md:hidden">
            @include('layouts.partials.search-form', [
                'formClass' => 'w-full',
                'inputClass' => 'input bg-surface-secondary border-transparent focus:border-primary focus:bg-surface',
            ])
        </div>
    </div>
</header>
