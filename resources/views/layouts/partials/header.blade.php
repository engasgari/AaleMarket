<header class="border-b border-line bg-surface sticky top-0 z-40">
    <div class="container-store">
        <div class="flex h-16 items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2 shrink-0">
                <span class="text-xl font-semibold tracking-tight text-primary">آله مارکت</span>
                <span class="hidden sm:inline text-xs text-ink-muted">AALE Market</span>
            </a>

            <form action="{{ route('search') }}" method="GET" class="hidden md:flex flex-1 max-w-xl mx-6">
                <input
                    type="search"
                    name="q"
                    value="{{ request('q') }}"
                    placeholder="جستجوی محصول، کد یا برند..."
                    class="input"
                    autocomplete="off"
                >
            </form>

            <nav class="flex items-center gap-1 sm:gap-2">
                <a href="{{ route('categories.index') }}" class="btn-ghost hidden sm:inline-flex">دسته‌بندی‌ها</a>
                @auth
                    <a href="{{ route('account.index') }}" class="btn-ghost">حساب کاربری</a>
                @else
                    <a href="{{ route('login') }}" class="btn-ghost">ورود</a>
                @endauth
                <livewire:cart-badge wire:key="storefront-cart-badge" />
                <a href="{{ route('search') }}" class="btn-ghost md:hidden" aria-label="جستجو">جستجو</a>
            </nav>
        </div>
    </div>
</header>
