@extends('layouts.storefront')

@section('title', 'راهنمای خرید | آله مارکت')
@section('meta_description', 'راهنمای مرحله‌به‌مرحله خرید از فروشگاه آنلاین آله مارکت — از انتخاب کالا تا پرداخت و پیگیری ارسال')

@section('content')
    <div class="container-store py-8 md:py-12">
        <nav class="mb-6 text-xs text-ink-muted">
            <a href="{{ route('home') }}" class="hover:text-ink">خانه</a>
            <span class="mx-1.5">/</span>
            <span class="text-ink">راهنمای خرید</span>
        </nav>

        <div class="mx-auto max-w-4xl">
            @include('storefront.pages.partials.page-hero', [
                'eyebrow' => 'آله مارکت',
                'title' => 'راهنمای خرید',
                'intro' => 'از ورود تا دریافت کالا؛ همه مراحل دقیقاً مطابق جریان واقعی سایت آله مارکت.',
                'icon' => 'fa-solid fa-bag-shopping',
            ])

            {{-- Quick overview strip --}}
            <div class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                @foreach([
                    ['icon' => 'fa-solid fa-mobile-screen', 'label' => 'ورود با پیامک'],
                    ['icon' => 'fa-solid fa-cart-plus', 'label' => 'افزودن به سبد'],
                    ['icon' => 'fa-solid fa-credit-card', 'label' => 'پرداخت'],
                    ['icon' => 'fa-solid fa-truck-fast', 'label' => 'ارسال و پیگیری'],
                ] as $chip)
                    <div class="flex items-center gap-3 rounded-xl border border-line bg-surface px-4 py-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                            <i class="{{ $chip['icon'] }}" aria-hidden="true"></i>
                        </span>
                        <span class="text-sm font-medium text-ink">{{ $chip['label'] }}</span>
                    </div>
                @endforeach
            </div>

            <div class="mt-8 space-y-5">
                @php
                    $steps = [
                        [
                            'n' => '۱',
                            'icon' => 'fa-solid fa-right-to-bracket',
                            'title' => 'ورود یا ثبت‌نام',
                            'items' => [
                                'از منوی حساب کاربری، «ورود» یا «ثبت‌نام» را انتخاب کنید.',
                                'شماره موبایل خود را وارد کنید (فرمت ۰۹xxxxxxxxx).',
                                'با کد یک‌بارمصرف پیامکی وارد شوید، یا در صورت فعال بودن با رمز عبور.',
                                'پس از ورود، پروفایل، آدرس‌ها و سفارش‌ها را از حساب کاربری مدیریت کنید.',
                            ],
                        ],
                        [
                            'n' => '۲',
                            'icon' => 'fa-solid fa-magnifying-glass',
                            'title' => 'انتخاب کالا و افزودن به سبد',
                            'items' => [
                                'از صفحه اصلی، دسته‌بندی‌ها، لیست محصولات یا جستجو کالای موردنظر را پیدا کنید.',
                                'در صفحه محصول، مشخصات، موجودی و قیمت را بررسی کنید.',
                                'در صورت وجود تنوع، گزینه مناسب را انتخاب کنید.',
                                'دکمه افزودن به سبد را بزنید و در صورت نیاز تعداد را در سبد تغییر دهید.',
                            ],
                        ],
                        [
                            'n' => '۳',
                            'icon' => 'fa-solid fa-cart-shopping',
                            'title' => 'سبد خرید',
                            'items' => [
                                'وارد صفحه «سبد خرید» شوید.',
                                'اقلام، تعداد و مبلغ را کنترل کنید؛ در صورت نیاز اصلاح یا حذف کنید.',
                                'با «ادامه خرید / تسویه حساب» به ثبت سفارش بروید.',
                                'اگر سبد نیمه‌کاره بماند، پیش‌نویس در «سفارش‌های من» قابل ادامه است.',
                            ],
                        ],
                        [
                            'n' => '۴',
                            'icon' => 'fa-solid fa-clipboard-list',
                            'title' => 'تسویه حساب (ثبت سفارش)',
                            'lead' => 'تسویه از مرحله اول شروع می‌شود و مرحله‌به‌مرحله جلو می‌رود:',
                            'items' => [
                                'آدرس: انتخاب آدرس ذخیره‌شده یا ثبت آدرس جدید (نام گیرنده، موبایل، استان، شهر، کد پستی ۱۰ رقمی و آدرس کامل).',
                                'ارسال: انتخاب روش ارسال فعال (تحویل حضوری، پست پیشتاز یا پیک موتوری).',
                                'تخفیف: در صورت داشتن کد تخفیف، اعمال کنید.',
                                'بازبینی: اقلام و مبلغ نهایی را ببینید، یادداشت بگذارید و «ثبت» را بزنید.',
                            ],
                            'note' => 'پس از ثبت، سفارش «در انتظار پرداخت» می‌شود و پیامک اطلاع‌رسانی ارسال می‌گردد.',
                        ],
                        [
                            'n' => '۵',
                            'icon' => 'fa-solid fa-wallet',
                            'title' => 'پرداخت',
                            'items' => [
                                'از «سفارش‌های من» یا جزئیات سفارش، دکمه «پرداخت» را بزنید.',
                                'روش پرداخت را انتخاب کنید: آنلاین، کارت‌به‌کارت یا نقدی.',
                                'پس از تأیید پرداخت، وضعیت «پرداخت‌شده» می‌شود و پیامک تأیید می‌آید.',
                            ],
                            'pills' => [
                                ['icon' => 'fa-solid fa-building-columns', 'label' => 'آنلاین'],
                                ['icon' => 'fa-solid fa-money-bill-transfer', 'label' => 'کارت‌به‌کارت'],
                                ['icon' => 'fa-solid fa-money-bill-wave', 'label' => 'نقدی'],
                            ],
                        ],
                        [
                            'n' => '۶',
                            'icon' => 'fa-solid fa-truck',
                            'title' => 'آماده‌سازی و ارسال',
                            'items' => [
                                'سفارش پس از پرداخت پردازش و برای ارسال آماده می‌شود.',
                                'پست: کد پیگیری پست ثبت می‌شود.',
                                'پیک موتوری: شماره تماس پیک اعلام می‌شود.',
                                'با وضعیت «ارسال‌شده»، پیامک می‌آید و اطلاعات پیگیری در جزئیات سفارش دیده می‌شود.',
                            ],
                        ],
                        [
                            'n' => '۷',
                            'icon' => 'fa-solid fa-box-open',
                            'title' => 'پیگیری سفارش',
                            'items' => [
                                'از حساب کاربری ← سفارش‌های من وضعیت را ببینید.',
                                'در جزئیات: اقلام، مبلغ، ارسال، پرداخت و پیگیری نمایش داده می‌شود.',
                                'سفارش‌های پرداخت‌نشده و پیش‌نویس‌ها در صورت نیاز قابل حذف یا ادامه هستند.',
                            ],
                        ],
                    ];
                @endphp

                @foreach($steps as $step)
                    <section class="overflow-hidden rounded-2xl border border-line bg-surface">
                        <div class="flex items-start gap-4 border-b border-line bg-surface-secondary/60 px-5 py-4">
                            <div class="relative">
                                <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-primary text-white">
                                    <i class="{{ $step['icon'] }} text-lg" aria-hidden="true"></i>
                                </span>
                                <span class="absolute -bottom-1 -left-1 flex h-5 w-5 items-center justify-center rounded-full bg-ink text-[10px] font-bold text-white">{{ $step['n'] }}</span>
                            </div>
                            <div class="pt-1">
                                <h2 class="text-base font-semibold text-ink">{{ $step['title'] }}</h2>
                                @isset($step['lead'])
                                    <p class="mt-1 text-xs text-ink-muted">{{ $step['lead'] }}</p>
                                @endisset
                            </div>
                        </div>
                        <div class="px-5 py-4">
                            @isset($step['pills'])
                                <div class="mb-4 flex flex-wrap gap-2">
                                    @foreach($step['pills'] as $pill)
                                        <span class="inline-flex items-center gap-1.5 rounded-full border border-line bg-surface-secondary px-3 py-1 text-xs text-ink">
                                            <i class="{{ $pill['icon'] }} text-primary" aria-hidden="true"></i>
                                            {{ $pill['label'] }}
                                        </span>
                                    @endforeach
                                </div>
                            @endisset
                            <ol class="space-y-2.5 text-sm leading-7 text-ink-muted">
                                @foreach($step['items'] as $i => $item)
                                    <li class="flex gap-3">
                                        <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-primary/10 text-[11px] font-semibold text-primary">{{ $i + 1 }}</span>
                                        <span>{{ $item }}</span>
                                    </li>
                                @endforeach
                            </ol>
                            @isset($step['note'])
                                <p class="mt-4 flex gap-2 rounded-xl border border-primary/20 bg-primary/5 px-3 py-2.5 text-xs leading-6 text-ink">
                                    <i class="fa-solid fa-circle-info mt-0.5 text-primary" aria-hidden="true"></i>
                                    <span>{{ $step['note'] }}</span>
                                </p>
                            @endisset
                        </div>
                    </section>
                @endforeach

                <section class="rounded-2xl border border-line bg-surface-secondary px-5 py-5">
                    <div class="flex items-start gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
                            <i class="fa-solid fa-lightbulb" aria-hidden="true"></i>
                        </span>
                        <div>
                            <h2 class="text-base font-semibold text-ink">نکته‌های مهم</h2>
                            <ul class="mt-3 space-y-2 text-sm leading-7 text-ink-muted">
                                <li class="flex gap-2"><i class="fa-solid fa-check mt-1.5 text-xs text-primary" aria-hidden="true"></i><span>قیمت‌ها به ریال است و هنگام ثبت ممکن است به‌روز شوند.</span></li>
                                <li class="flex gap-2"><i class="fa-solid fa-check mt-1.5 text-xs text-primary" aria-hidden="true"></i><span>موجودی در لحظه سفارش بررسی می‌شود.</span></li>
                                <li class="flex gap-2"><i class="fa-solid fa-check mt-1.5 text-xs text-primary" aria-hidden="true"></i><span>جزئیات حقوقی را در <a href="{{ route('pages.terms') }}" class="text-primary hover:underline">قوانین</a> و <a href="{{ route('pages.privacy') }}" class="text-primary hover:underline">حریم خصوصی</a> بخوانید.</span></li>
                            </ul>
                        </div>
                    </div>
                </section>
            </div>

            @include('storefront.pages.partials.legal-nav')
        </div>
    </div>
@endsection
