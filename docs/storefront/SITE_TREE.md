# درخت‌واره ساختار فروشگاه آله مارکت

تاریخ: 2026-11-30  
دامنه: `shop.aale.ir` (Storefront + Account + Checkout + Admin)

تم رنگ فعلی (ثابت بماند):

- Primary: `#172B4D`
- Primary dark: `#0F1C33`
- Surface: `#FFFFFF` / Secondary: `#F5F7FA`
- Ink: `#202936` / Muted: `#6B7280`
- Line: `#E5E7EB`
- Success / Danger / Warning: `#0F766E` / `#B91C1C` / `#B45309`

---

## ۱) درخت کلی (Storefront)

```text
آله مارکت (layouts/storefront)
├── خانه                         GET /                         home
├── کاتالوگ
│   ├── همه محصولات              GET /products                 products.index
│   ├── مقایسه محصولات           GET /products/compare         products.compare
│   ├── صفحه محصول               GET /products/{slug}          products.show
│   ├── دسته‌بندی‌ها              GET /categories               categories.index
│   ├── صفحه دسته                GET /categories/{slug}        categories.show
│   ├── جستجو                    GET /search                   search
│   └── پیشنهاد جستجو (API)      GET /search/suggest           search.suggest
├── سبد خرید                     GET /cart                     cart.index
├── هویت
│   ├── ورود                     GET /login                    login          [guest]
│   ├── ثبت‌نام                   GET /register                 register       [guest]
│   └── خروج                     POST /logout                  logout         [auth]
├── حساب کاربری                  [auth]
│   ├── داشبورد حساب             GET /account                  account.index
│   ├── پروفایل                  GET /account/profile          account.profile
│   ├── آدرس‌ها                   GET /account/addresses        account.addresses.index
│   ├── سفارش‌ها                  GET /account/orders           account.orders.index
│   └── جزئیات سفارش             GET /account/orders/{order}   account.orders.show
├── تسویه حساب                   GET /checkout                 checkout       [auth]
└── پرداخت
    └── کال‌بک زرین‌پال           GET /payments/zarinpal/callback  payments.zarinpal.callback
```

### جریان خرید (Happy Path)

```text
خانه / دسته / جستجو
   → صفحه محصول
      → افزودن به سبد
         → سبد خرید
            → ورود (در صورت نیاز)
               → تسویه حساب (آدرس → ارسال → پرداخت)
                  → ثبت سفارش
                     → سفارش‌های من / جزئیات سفارش
```

---

## ۲) درخت Admin (`/admin`, middleware: auth + admin)

```text
پنل مدیریت (layouts/admin)
├── داشبورد                      GET /admin                    admin.dashboard
├── کاتالوگ
│   ├── محصولات                  GET /admin/products           admin.products.index
│   ├── ایجاد محصول              GET /admin/products/create    admin.products.create
│   ├── ویرایش محصول             GET /admin/products/{id}/edit admin.products.edit
│   ├── دسته‌ها                   GET /admin/categories         admin.categories.index
│   ├── ایجاد/ویرایش دسته
│   ├── برندها                   GET /admin/brands             admin.brands.index
│   └── ایجاد/ویرایش برند
├── انبار و موجودی
│   ├── انبارها                  GET /admin/warehouses
│   ├── موجودی                   GET /admin/inventory
│   └── گردش موجودی              GET /admin/inventory/movements
├── سفارش و مشتری
│   ├── سفارش‌ها                  GET /admin/orders
│   ├── جزئیات سفارش             GET /admin/orders/{order}
│   └── مشتریان                  GET /admin/customers
├── پرداخت و ارسال
│   ├── پرداخت‌ها                 GET /admin/payments
│   ├── روش‌های پرداخت            GET /admin/payment-methods
│   ├── کوپن‌ها                   GET /admin/coupons
│   └── روش‌های ارسال             GET /admin/shipping
└── سیستم
    ├── لاگ پیامک                GET /admin/sms-logs
    ├── لاگ فعالیت               GET /admin/activity-logs
    └── تنظیمات                  GET /admin/settings
```

---

## ۳) نگاشت View / Componentهای کلیدی Storefront

| مسیر | Livewire / View | Layout partialهای مهم |
|------|-----------------|------------------------|
| `/` | `HomePage` → `livewire/catalog/home-page` | header, footer, banner, carousel |
| `/products` | `ProductIndex` | filters + product-grid |
| `/products/{slug}` | `ProductShow` | gallery, buy box, tabs |
| `/categories` | `CategoryIndex` | category cards |
| `/categories/{slug}` | `CategoryShow` | filters + grid |
| `/search` | `SearchPage` | search + grid |
| `/cart` | `CartPage` + `CartBadge` | cart dock / page |
| `/checkout` | `CheckoutPage` | multi-step |
| `/account*` | account + profile/orders/addresses | account hub |
| `/login` `/register` | Identity Livewire | auth forms |

---

## ۴) ناوبری موبایل هدف (ساختار شبیه دیجی‌کالا، تم آله)

```text
[ هدر موبایل ]
  ردیف ۱: لوگو آله مارکت
  ردیف ۲: جستجوی تمام‌عرض

[ محتوای صفحه ]
  + padding-bottom برای تب‌بار

[ تب‌بار پایین — فقط < md ]
  خانه | دسته‌ها | سبد | حساب
```

جزئیات پیاده‌سازی: `docs/storefront/MOBILE_STRUCTURE.md`  
ایرادات UI/UX برای بررسی بعدی: `docs/storefront/UI_UX_AUDIT.md`
