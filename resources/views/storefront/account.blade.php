@extends('layouts.storefront')

@section('title', 'حساب کاربری | آله مارکت')

@section('content')
    <div class="container-store py-6 md:py-10">
        <h1 class="text-xl font-semibold text-ink md:text-2xl">حساب کاربری</h1>
        <p class="mt-2 text-sm text-ink-muted">خوش آمدید، {{ auth()->user()->name }}</p>

        {{-- Mobile: Digikala-like list rows --}}
        <div class="mt-6 overflow-hidden rounded-xl border border-line bg-surface md:hidden">
            <a href="{{ route('account.profile') }}" class="flex items-center gap-3 border-b border-line px-4 py-3.5 hover:bg-surface-secondary">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary"><i class="fa-solid fa-user-pen" aria-hidden="true"></i></span>
                <span class="min-w-0 flex-1">
                    <span class="block text-sm font-medium">تنظیمات پروفایل</span>
                    <span class="mt-0.5 block text-xs text-ink-muted">نام، ایمیل، موبایل و رمز عبور</span>
                </span>
                <i class="fa-solid fa-chevron-left text-[10px] text-ink-muted" aria-hidden="true"></i>
            </a>
            <a href="{{ route('account.addresses.index') }}" class="flex items-center gap-3 border-b border-line px-4 py-3.5 hover:bg-surface-secondary">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary"><i class="fa-solid fa-location-dot" aria-hidden="true"></i></span>
                <span class="min-w-0 flex-1">
                    <span class="block text-sm font-medium">مدیریت آدرس‌ها</span>
                    <span class="mt-0.5 block text-xs text-ink-muted">ذخیره و انتخاب آدرس ارسال</span>
                </span>
                <i class="fa-solid fa-chevron-left text-[10px] text-ink-muted" aria-hidden="true"></i>
            </a>
            <a href="{{ route('account.orders.index') }}" class="flex items-center gap-3 border-b border-line px-4 py-3.5 hover:bg-surface-secondary">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary"><i class="fa-solid fa-box" aria-hidden="true"></i></span>
                <span class="min-w-0 flex-1">
                    <span class="block text-sm font-medium">سفارش‌های من</span>
                    <span class="mt-0.5 block text-xs text-ink-muted">پیگیری وضعیت سفارش‌ها</span>
                </span>
                <i class="fa-solid fa-chevron-left text-[10px] text-ink-muted" aria-hidden="true"></i>
            </a>
            <a href="{{ route('cart.index') }}" class="flex items-center gap-3 border-b border-line px-4 py-3.5 hover:bg-surface-secondary">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary"><i class="fa-solid fa-cart-shopping" aria-hidden="true"></i></span>
                <span class="min-w-0 flex-1">
                    <span class="block text-sm font-medium">سبد خرید</span>
                    <span class="mt-0.5 block text-xs text-ink-muted">مشاهده کالاهای انتخاب‌شده</span>
                </span>
                <i class="fa-solid fa-chevron-left text-[10px] text-ink-muted" aria-hidden="true"></i>
            </a>
            @if(auth()->user()->isAdmin() || auth()->user()->roles()->exists())
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 border-b border-line px-4 py-3.5 hover:bg-surface-secondary">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary"><i class="fa-solid fa-gauge-high" aria-hidden="true"></i></span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-sm font-medium">پنل مدیریت</span>
                        <span class="mt-0.5 block text-xs text-ink-muted">مدیریت فروشگاه</span>
                    </span>
                    <i class="fa-solid fa-chevron-left text-[10px] text-ink-muted" aria-hidden="true"></i>
                </a>
            @endif
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="flex w-full items-center gap-3 px-4 py-3.5 text-right hover:bg-surface-secondary">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-danger/10 text-danger"><i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i></span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-sm font-medium text-danger">خروج</span>
                        <span class="mt-0.5 block text-xs text-ink-muted">پایان نشست کاربری</span>
                    </span>
                </button>
            </form>
        </div>

        {{-- Desktop cards --}}
        <div class="mt-8 hidden gap-4 sm:grid-cols-2 lg:grid-cols-3 md:grid">
            <a href="{{ route('account.profile') }}" class="card-surface p-5 hover:bg-surface-secondary">
                <div class="text-sm font-medium">تنظیمات پروفایل</div>
                <div class="mt-2 text-xs text-ink-muted">نام، ایمیل، موبایل و رمز عبور</div>
            </a>
            <a href="{{ route('account.addresses.index') }}" class="card-surface p-5 hover:bg-surface-secondary">
                <div class="text-sm font-medium">مدیریت آدرس‌ها</div>
                <div class="mt-2 text-xs text-ink-muted">ذخیره و انتخاب آدرس ارسال</div>
            </a>
            <a href="{{ route('account.orders.index') }}" class="card-surface p-5 hover:bg-surface-secondary">
                <div class="text-sm font-medium">سفارش‌های من</div>
                <div class="mt-2 text-xs text-ink-muted">پیگیری وضعیت سفارش‌ها</div>
            </a>
            <a href="{{ route('cart.index') }}" class="card-surface p-5 hover:bg-surface-secondary">
                <div class="text-sm font-medium">سبد خرید</div>
                <div class="mt-2 text-xs text-ink-muted">مشاهده کالاهای انتخاب‌شده</div>
            </a>
            @if(auth()->user()->isAdmin() || auth()->user()->roles()->exists())
                <a href="{{ route('admin.dashboard') }}" class="card-surface p-5 hover:bg-surface-secondary">
                    <div class="text-sm font-medium">پنل مدیریت</div>
                    <div class="mt-2 text-xs text-ink-muted">مدیریت فروشگاه</div>
                </a>
            @endif
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="card-surface w-full p-5 text-right hover:bg-surface-secondary">
                    <div class="text-sm font-medium">خروج</div>
                    <div class="mt-2 text-xs text-ink-muted">پایان نشست کاربری</div>
                </button>
            </form>
        </div>
    </div>
@endsection
