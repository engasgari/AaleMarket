<nav
    class="mobile-bottom-nav md:hidden {{ $hidden ? '!hidden' : '' }}"
    aria-label="ناوبری موبایل"
    @if($hidden) aria-hidden="true" @endif
    wire:key="mobile-bottom-nav-{{ auth()->id() ?? 'guest' }}-{{ $count }}"
>
    <a
        href="{{ route('home') }}"
        class="mobile-bottom-nav__item {{ $active === 'home' ? 'is-active' : '' }}"
        @if($active === 'home') aria-current="page" @endif
        @if($hidden) tabindex="-1" @endif
    >
        <i class="fa-solid fa-house" aria-hidden="true"></i>
        <span>خانه</span>
    </a>

    <a
        href="{{ route('categories.index') }}"
        class="mobile-bottom-nav__item {{ $active === 'categories' ? 'is-active' : '' }}"
        @if($active === 'categories') aria-current="page" @endif
        @if($hidden) tabindex="-1" @endif
    >
        <i class="fa-solid fa-table-cells" aria-hidden="true"></i>
        <span>دسته‌ها</span>
    </a>

    <a
        href="{{ route('cart.index') }}"
        class="mobile-bottom-nav__item {{ $active === 'cart' ? 'is-active' : '' }}"
        @if($active === 'cart') aria-current="page" @endif
        @if($hidden) tabindex="-1" @endif
    >
        <span class="relative inline-flex">
            <i class="fa-solid fa-cart-shopping" aria-hidden="true"></i>
            @if($count > 0)
                <span class="mobile-bottom-nav__badge">{{ $count > 99 ? '99+' : $count }}</span>
            @endif
        </span>
        <span>سبد</span>
    </a>

    <a
        href="{{ $accountUrl }}"
        class="mobile-bottom-nav__item {{ $active === 'account' ? 'is-active' : '' }}"
        @if($active === 'account') aria-current="page" @endif
        @if($hidden) tabindex="-1" @endif
    >
        <i class="fa-solid fa-user" aria-hidden="true"></i>
        <span>{{ $accountLabel }}</span>
    </a>
</nav>
