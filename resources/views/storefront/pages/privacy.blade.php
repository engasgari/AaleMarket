@extends('layouts.storefront')

@section('title', 'حریم خصوصی | آله مارکت')
@section('meta_description', 'سیاست حریم خصوصی فروشگاه آنلاین آله مارکت — نحوه جمع‌آوری، نگهداری و استفاده از اطلاعات کاربران مطابق قوانین جمهوری اسلامی ایران')

@section('content')
    <div class="container-store py-8 md:py-12">
        <nav class="mb-6 text-xs text-ink-muted">
            <a href="{{ route('home') }}" class="hover:text-ink">خانه</a>
            <span class="mx-1.5">/</span>
            <span class="text-ink">حریم خصوصی</span>
        </nav>

        <div class="mx-auto max-w-4xl">
            @include('storefront.pages.partials.page-hero', [
                'eyebrow' => 'حفاظت از داده',
                'title' => 'حریم خصوصی',
                'intro' => 'آله مارکت (بیکران پایش آله) اطلاعات شما را مطابق قوانین جمهوری اسلامی ایران، از جمله قانون تجارت الکترونیکی، محرمانه نگه می‌دارد.',
                'icon' => 'fa-solid fa-shield-halved',
                'updatedAt' => 'آذر ۱۴۰۴',
            ])

            <div class="mt-6 grid gap-3 sm:grid-cols-3">
                @foreach([
                    ['icon' => 'fa-solid fa-lock', 'title' => 'محرمانگی', 'text' => 'دسترسی محدود و مبتنی بر نیاز'],
                    ['icon' => 'fa-solid fa-file-contract', 'title' => 'مبنای قانونی', 'text' => 'تجارت الکترونیکی و مقررات جاری'],
                    ['icon' => 'fa-solid fa-user-shield', 'title' => 'حقوق کاربر', 'text' => 'مشاهده و اصلاح اطلاعات حساب'],
                ] as $card)
                    <div class="rounded-2xl border border-line bg-surface p-4">
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-primary/10 text-primary">
                            <i class="{{ $card['icon'] }}" aria-hidden="true"></i>
                        </span>
                        <h2 class="mt-3 text-sm font-semibold text-ink">{{ $card['title'] }}</h2>
                        <p class="mt-1 text-xs leading-6 text-ink-muted">{{ $card['text'] }}</p>
                    </div>
                @endforeach
            </div>

            @php
                $sections = [
                    [
                        'icon' => 'fa-solid fa-circle-info',
                        'title' => 'دامنه اعمال',
                        'html' => '<p>این سیاست برای استفاده از وب‌سایت آله مارکت، حساب کاربری، ثبت سفارش، پرداخت، ارسال پیامک‌های خدماتی و ارتباط با پشتیبانی اعمال می‌شود. استفاده از سایت به‌منزله آگاهی از مفاد این صفحه است.</p>',
                    ],
                    [
                        'icon' => 'fa-solid fa-database',
                        'title' => 'اطلاعاتی که جمع‌آوری می‌شود',
                        'list' => [
                            'اطلاعات هویتی و ارتباطی: نام، شماره موبایل، و در صورت ارائه، ایمیل.',
                            'اطلاعات ارسال: استان، شهر، کد پستی، آدرس کامل و مشخصات گیرنده.',
                            'اطلاعات سفارش و پرداخت: اقلام، مبالغ، روش و وضعیت پرداخت، و در کارت‌به‌کارت کد پیگیری اعلامی کاربر.',
                            'اطلاعات فنی حداقلی برای امنیت: مانند نشانی IP، زمان دسترسی و رویدادهای ورود.',
                            'پیامک‌های خدماتی (کد ورود، ثبت سفارش، پرداخت و ارسال) که برای انجام قرارداد فروش ضروری‌اند.',
                        ],
                    ],
                    [
                        'icon' => 'fa-solid fa-bullseye',
                        'title' => 'اهداف استفاده از اطلاعات',
                        'list' => [
                            'احراز هویت و مدیریت حساب کاربری',
                            'ثبت، پردازش، ارسال و پشتیبانی سفارش‌ها',
                            'انجام پرداخت و پیگیری وضعیت مالی سفارش',
                            'ارسال پیامک‌های خدماتی مرتبط با سفارش و ورود',
                            'بهبود امنیت، جلوگیری از سوءاستفاده و رفع اشکال فنی',
                            'پاسخ به درخواست‌های قانونی مراجع صالح جمهوری اسلامی ایران',
                        ],
                    ],
                    [
                        'icon' => 'fa-solid fa-share-nodes',
                        'title' => 'اشتراک‌گذاری با اشخاص ثالث',
                        'lead' => 'اطلاعات شما بدون مبنای قانونی یا ضرورت قراردادی در اختیار دیگران قرار نمی‌گیرد، مگر در موارد زیر:',
                        'list' => [
                            'درگاه پرداخت بانکی/پرداخت‌یار برای انجام تراکنش آنلاین',
                            'سامانه پیامکی برای ارسال پیامک‌های خدماتی',
                            'شرکت‌های حمل‌ونقل یا پیک، صرفاً به میزان لازم برای تحویل کالا',
                            'مراجع قضایی یا اداری صالح طبق قانون',
                        ],
                    ],
                    [
                        'icon' => 'fa-solid fa-server',
                        'title' => 'نگهداری و امنیت اطلاعات',
                        'html' => '<p>اطلاعات برای مدت لازم جهت انجام تعهدات قراردادی، الزامات قانونی و رسیدگی به اختلافات نگهداری می‌شود. دسترسی کارکنان محدود و بر اساس نیاز شغلی است. با این حال هیچ سامانه‌ای امنیت مطلق ندارد؛ کاربر نیز موظف است از حساب و کدهای یک‌بارمصرف خود محافظت کند.</p>',
                    ],
                    [
                        'icon' => 'fa-solid fa-user-check',
                        'title' => 'حقوق کاربر',
                        'list' => [
                            'مشاهده و به‌روزرسانی اطلاعات پروفایل و آدرس‌ها از طریق حساب کاربری',
                            'درخواست اصلاح اطلاعات نادرست',
                            'انصراف از پیامک‌های غیرخدماتی/تبلیغاتی در صورت ارسال چنین پیام‌هایی (پیامک‌های خدماتی سفارش و ورود جزء الزامات خرید هستند)',
                        ],
                    ],
                    [
                        'icon' => 'fa-solid fa-cookie',
                        'title' => 'کوکی و فناوری‌های مشابه',
                        'html' => '<p>برای حفظ نشست ورود، امنیت و عملکرد سبد خرید ممکن است از کوکی یا حافظه مرورگر استفاده شود. غیرفعال کردن برخی کوکی‌ها می‌تواند مانع کارکرد صحیح ورود یا خرید شود.</p>',
                    ],
                    [
                        'icon' => 'fa-solid fa-rotate',
                        'title' => 'تغییرات این سیاست',
                        'html' => '<p>آله مارکت می‌تواند این صفحه را به‌روز کند. نسخه جدید از زمان انتشار در همین نشانی معتبر است. ادامه استفاده از سایت پس از به‌روزرسانی به‌منزله پذیرش نسخه جدید است.</p>',
                    ],
                    [
                        'icon' => 'fa-solid fa-envelope',
                        'title' => 'تماس',
                        'html' => '<p>برای پرسش درباره حریم خصوصی با فروشگاه آله مارکت (شرکت بیکران پایش آله) از طریق وب‌سایت <a href="https://shop.aale.ir" class="text-primary hover:underline" dir="ltr">shop.aale.ir</a> در ارتباط باشید.</p>',
                    ],
                ];
            @endphp

            <div class="mt-8 space-y-4">
                @foreach($sections as $section)
                    <section class="overflow-hidden rounded-2xl border border-line bg-surface">
                        <div class="flex items-center gap-3 border-b border-line bg-surface-secondary/50 px-5 py-3.5">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
                                <i class="{{ $section['icon'] }}" aria-hidden="true"></i>
                            </span>
                            <h2 class="text-base font-semibold text-ink">{{ $section['title'] }}</h2>
                        </div>
                        <div class="space-y-3 px-5 py-4 text-sm leading-7 text-ink-muted">
                            @isset($section['lead'])
                                <p>{{ $section['lead'] }}</p>
                            @endisset
                            @isset($section['html'])
                                {!! $section['html'] !!}
                            @endisset
                            @isset($section['list'])
                                <ul class="space-y-2">
                                    @foreach($section['list'] as $item)
                                        <li class="flex gap-2">
                                            <i class="fa-solid fa-circle-dot mt-2 text-[8px] text-primary" aria-hidden="true"></i>
                                            <span>{{ $item }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            @endisset
                        </div>
                    </section>
                @endforeach
            </div>

            @include('storefront.pages.partials.legal-nav')
        </div>
    </div>
@endsection
