@extends('layouts.storefront')

@section('title', 'قوانین و مقررات | آله مارکت')
@section('meta_description', 'قوانین و مقررات خرید از فروشگاه آنلاین آله مارکت مطابق قوانین جمهوری اسلامی ایران')

@section('content')
    <div class="container-store py-8 md:py-12">
        <nav class="mb-6 text-xs text-ink-muted">
            <a href="{{ route('home') }}" class="hover:text-ink">خانه</a>
            <span class="mx-1.5">/</span>
            <span class="text-ink">قوانین و مقررات</span>
        </nav>

        <div class="mx-auto max-w-4xl">
            @include('storefront.pages.partials.page-hero', [
                'eyebrow' => 'چارچوب حقوقی',
                'title' => 'قوانین و مقررات',
                'intro' => 'استفاده از آله مارکت و ثبت سفارش به‌منزله پذیرش این قوانین است؛ در چارچوب قوانین جمهوری اسلامی ایران، قانون مدنی، تجارت الکترونیکی و حمایت از حقوق مصرف‌کننده.',
                'icon' => 'fa-solid fa-scale-balanced',
                'updatedAt' => 'آذر ۱۴۰۴',
            ])

            <div class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                @foreach([
                    ['icon' => 'fa-solid fa-id-card', 'label' => 'اهلیت و عضویت'],
                    ['icon' => 'fa-solid fa-file-signature', 'label' => 'قرارداد الکترونیک'],
                    ['icon' => 'fa-solid fa-truck', 'label' => 'ارسال و تحویل'],
                    ['icon' => 'fa-solid fa-gavel', 'label' => 'قانون حاکم ایران'],
                ] as $chip)
                    <div class="flex items-center gap-3 rounded-xl border border-line bg-surface px-4 py-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                            <i class="{{ $chip['icon'] }}" aria-hidden="true"></i>
                        </span>
                        <span class="text-sm font-medium text-ink">{{ $chip['label'] }}</span>
                    </div>
                @endforeach
            </div>

            @php
                $sections = [
                    [
                        'icon' => 'fa-solid fa-book',
                        'title' => 'تعاریف',
                        'list' => [
                            'فروشگاه / آله مارکت: فروشگاه آنلاین متعلق به شرکت بیکران پایش آله.',
                            'کاربر / خریدار: شخص حقیقی دارای اهلیت قانونی که در سایت ثبت‌نام یا خرید می‌کند.',
                            'سفارش: درخواست خرید ثبت‌شده پس از طی مراحل تسویه حساب.',
                            'کالا: محصولات کاتالوگ (الکترونیک، شبکه، دوربین مداربسته، اتوماسیون و موارد مشابه).',
                        ],
                    ],
                    [
                        'icon' => 'fa-solid fa-user-lock',
                        'title' => 'شرایط عضویت و اهلیت',
                        'list' => [
                            'کاربر باید دارای اهلیت قانونی برای انعقاد قرارداد باشد.',
                            'اطلاعات ثبت‌شده باید صحیح و متعلق به کاربر یا با رضایت ذی‌نفع باشد.',
                            'مسئولیت حفظ محرمانگی حساب، رمز و کدهای یک‌بارمصرف با کاربر است.',
                            'استفاده غیرمجاز، جعل هویت یا اخلال در سامانه ممنوع و قابل پیگرد است.',
                        ],
                    ],
                    [
                        'icon' => 'fa-solid fa-cart-flatbed',
                        'title' => 'فرایند سفارش و انعقاد قرارداد',
                        'list' => [
                            'نمایش کالا پیشنهاد فروش است؛ قرارداد با ثبت موفق سفارش و تأیید امکان تأمین/پرداخت وفق رویه سایت شکل می‌گیرد.',
                            'مراحل خرید: انتخاب کالا، سبد، تسویه (آدرس، ارسال، تخفیف، بازبینی)، ثبت و سپس انتخاب روش پرداخت.',
                            'تا قبل از پرداخت موفق یا تأیید دستی، در موارد مغایرت قیمت، اتمام موجودی یا خطای سیستمی امکان اصلاح/لغو و استرداد وجه وجود دارد.',
                            'پیامک‌های خدماتی ثبت سفارش، پرداخت و ارسال جزء اطلاع‌رسانی قراردادی‌اند.',
                        ],
                    ],
                    [
                        'icon' => 'fa-solid fa-tags',
                        'title' => 'قیمت، موجودی و مالیات',
                        'list' => [
                            'مبالغ به ریال ایران اعلام می‌شود و ممکن است پیش از ثبت نهایی به‌روز شود.',
                            'موجودی در لحظه ثبت سفارش کنترل می‌شود.',
                            'عوارض یا مالیات قانونی در صورتحساب اعمال خواهد شد.',
                        ],
                    ],
                    [
                        'icon' => 'fa-solid fa-credit-card',
                        'title' => 'پرداخت',
                        'list' => [
                            'روش‌های فعال ممکن است شامل آنلاین، کارت‌به‌کارت و نقدی باشد.',
                            'در پرداخت آنلاین، کاربر به درگاه معتبر هدایت می‌شود.',
                            'در کارت‌به‌کارت، اعلام کد پیگیری صحیح بر عهده خریدار است و پس از تأیید مالی پردازش می‌شود.',
                            'پرداخت نقدی منوط به پذیرش شرایط اعلامی و هماهنگی مالی است.',
                        ],
                    ],
                    [
                        'icon' => 'fa-solid fa-truck-ramp-box',
                        'title' => 'ارسال و تحویل',
                        'list' => [
                            'روش‌های ارسال بر اساس گزینه‌های فعال (حضوری، پست یا پیک) ارائه می‌شود.',
                            'هزینه و زمان تقریبی در مرحله انتخاب روش ارسال مشخص می‌گردد.',
                            'آدرس و شماره تماس صحیح بر عهده خریدار است.',
                            'در پست کد پیگیری و در پیک شماره تماس پیک پس از ارسال اطلاع‌رسانی می‌شود.',
                        ],
                    ],
                    [
                        'icon' => 'fa-solid fa-rotate-left',
                        'title' => 'انصراف، مرجوعی و گارانتی',
                        'list' => [
                            'حقوق قانونی مصرف‌کننده محترم است؛ جزئیات مرجوعی و گارانتی مطابق اعلام فروشگاه و ضوابط قانونی است.',
                            'کالاهای خاص (سفارشی، مصرفی یا با پلمب گارانتی بازشده) ممکن است محدودیت مرجوعی داشته باشند.',
                            'برای مرجوعی یا گارانتی از حساب کاربری و پشتیبانی اقدام کنید.',
                        ],
                    ],
                    [
                        'icon' => 'fa-solid fa-triangle-exclamation',
                        'title' => 'مسئولیت‌ها و محدودیت‌ها',
                        'list' => [
                            'فروشگاه در حدود متعارف برای صحت اطلاعات و انجام سفارش تلاش می‌کند.',
                            'در قوه قاهره یا اختلال زیرساخت‌های خارج از کنترل، تعهدات با تأخیر معقول انجام می‌شود.',
                            'استفاده نادرست یا نصب خارج از دستورالعمل سازنده بر عهده کاربر است مگر خلاف گارانتی معتبر.',
                        ],
                    ],
                    [
                        'icon' => 'fa-solid fa-copyright',
                        'title' => 'مالکیت معنوی',
                        'html' => '<p>نام، نشان، محتوا و نرم‌افزار فروشگاه متعلق به آله مارکت / بیکران پایش آله یا دارندگان مجوز است. نسخه‌برداری بدون اجازه کتبی ممنوع است.</p>',
                    ],
                    [
                        'icon' => 'fa-solid fa-landmark',
                        'title' => 'قانون حاکم و حل اختلاف',
                        'html' => '<p>این قوانین تابع قوانین جمهوری اسلامی ایران است. ابتدا از طریق پشتیبانی حل مسالمت‌آمیز صورت می‌گیرد؛ در غیر این صورت مراجع صالح قضایی ایران صلاحیت دارند.</p>',
                    ],
                    [
                        'icon' => 'fa-solid fa-headset',
                        'title' => 'تماس',
                        'html' => '<p>فروشگاه آله مارکت — شرکت بیکران پایش آله — <a href="https://shop.aale.ir" class="text-primary hover:underline" dir="ltr">shop.aale.ir</a></p>',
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
                            @isset($section['html'])
                                {!! $section['html'] !!}
                            @endisset
                            @isset($section['list'])
                                <ul class="space-y-2">
                                    @foreach($section['list'] as $item)
                                        <li class="flex gap-2">
                                            <i class="fa-solid fa-check mt-1.5 text-xs text-primary" aria-hidden="true"></i>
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
