<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Catalog\Models\Attribute;
use App\Modules\Catalog\Models\AttributeValue;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductAttribute;
use App\Modules\Catalog\Models\ProductQuestion;
use App\Modules\Catalog\Models\ProductReview;
use App\Modules\Catalog\Models\ProductTag;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Enums\PaymentStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductExperienceSeeder extends Seeder
{
    public function run(): void
    {
        $this->enrichDescriptions();
        $this->seedAttributesAndSpecs();
        $this->seedTagsAndRelated();
        $this->seedReviewsAndQuestions();
        $this->seedCoPurchaseOrders();
    }

    private function enrichDescriptions(): void
    {
        $copy = [
            'priz-houshmand' => [
                'short' => 'کنترل از راه دور، زمان‌بندی مصرف و پایش انرژی از اپلیکیشن آله — مناسب خانه و دفتر.',
                'body' => <<<'TXT'
پریز هوشمند آله برای کسانی طراحی شده که می‌خواهند مصرف برق را بدون سیم‌کشی اضافه، هوشمند کنند.

قابلیت‌های کلیدی:
• روشن و خاموش از راه دور از طریق اپلیکیشن آله
• زمان‌بندی روزانه و هفتگی برای لوازم خانگی
• پایش تقریبی مصرف انرژی و هشدار اضافه جریان
• سازگار با سناریوهای خانه هوشمند آله
• نصب آسان بدون نیاز به نصاب

کاربرد پیشنهادی: لامپ، شارژر، قهوه‌ساز، سیستم صوتی و تجهیزات اداری کم‌مصرف.
این محصول با اکوسیستم UPS و سوییچ شبکه آله بهترین تجربه را می‌دهد.
TXT,
            ],
            'ghalade-houshmand' => [
                'short' => 'ردیابی موقعیت، محدوده امن و پایش فعالیت حیوان خانگی با اتصال پایدار.',
                'body' => <<<'TXT'
قلاده هوشمند آله مراقبت از حیوان خانگی را ساده می‌کند.

ویژگی‌ها:
• ردیابی موقعیت روی نقشه
• تعریف محدوده امن و هشدار خروج
• پایش سطح فعالیت روزانه
• باتری قابل شارژ با عمر مناسب استفاده شهری
• طراحی سبک و مقاوم در برابر رطوبت سطحی

مناسب سگ و گربه شهری. همراه با اپلیکیشن آله و اعلان‌های لحظه‌ای.
TXT,
            ],
            'ups-houshmand' => [
                'short' => 'برق پایدار برای تجهیزات حساس با پایش آنلاین وضعیت باتری و بار.',
                'body' => <<<'TXT'
UPS هوشمند آله از تجهیزات شبکه، دوربین و سیستم‌های هوشمند در قطعی برق محافظت می‌کند.

نکات مهم:
• گزارش وضعیت باتری، بار و قطعی برق
• مناسب رک کوچک، مودم، سوییچ و NVR
• هشدار از طریق اپلیکیشن آله
• طراحی جمع‌وجور برای فضای اداری و خانگی

پیشنهاد می‌شود همراه کابل شبکه Cat6 و سوییچ گیگابیتی آله استفاده شود.
TXT,
            ],
            'switch-8port-gigabit' => [
                'short' => 'سوییچ ۸ پورت گیگابیتی بدون فن برای دفاتر کوچک و خانه هوشمند.',
                'body' => <<<'TXT'
سوییچ شبکه ۸ پورت گیگابیتی آله پهنای باند پایدار برای دوربین، Access Point و سیستم‌های هوشمند فراهم می‌کند.

مشخصات برجسته:
• ۸ پورت ۱۰/۱۰۰/۱۰۰۰
• Plug & Play بدون نیاز به تنظیم پیچیده
• بدنه فلزی و عملکرد بی‌صدا
• مناسب رک دیواری و میز کار

با کابل Cat6 آله بهترین کیفیت لینک را تجربه کنید.
TXT,
            ],
            'cctv-dome-2mp' => [
                'short' => 'دوربین دام ۲ مگاپیکسل با دید در شب و نصب آسان برای فضای داخلی.',
                'body' => <<<'TXT'
دوربین مداربسته دام ۲ مگاپیکسل آله برای نظارت داخلی فروشگاه، منزل و دفتر طراحی شده است.

• وضوح Full HD
• دید در شب مادون قرمز
• زاویه پوشش مناسب فضای متوسط
• سازگار با NVR و زیرساخت شبکه آله

برای پایداری تصویر، سوییچ گیگابیتی و کابل Cat6 توصیه می‌شود.
TXT,
            ],
            'cable-cat6' => [
                'short' => 'کابل شبکه Cat6 روکش‌دار برای لینک پایدار گیگابیتی در فواصل استاندارد.',
                'body' => <<<'TXT'
کابل شبکه Cat6 آله برای اتصال دوربین، سوییچ، UPS هوشمند و تجهیزات شبکه به کار می‌رود.

• پشتیبانی از سرعت گیگابیت
• روکش مقاوم در برابر پیچش
• مناسب بسترکشی ساختمانی و رک
• مکمل ایده‌آل برای سوییچ و دوربین آله

این کابل در سفارش‌های ترکیبی با سوییچ و دوربین بیشترین هم‌خرید را دارد.
TXT,
            ],
        ];

        foreach ($copy as $slug => $data) {
            Product::query()->where('slug', $slug)->update([
                'short_description' => $data['short'],
                'description' => $data['body'],
            ]);
        }
    }

    private function seedAttributesAndSpecs(): void
    {
        $defs = [
            'warranty' => ['name' => 'گارانتی', 'values' => ['۱۸ ماه آله', '۱۲ ماه آله']],
            'connectivity' => ['name' => 'نوع اتصال', 'values' => ['وای‌فای', 'اترنت', 'بلوتوث']],
            'color' => ['name' => 'رنگ', 'values' => ['سفید', 'مشکی', 'طوسی']],
            'power' => ['name' => 'منبع تغذیه', 'values' => ['برق شهری', 'باتری داخلی', 'PoE']],
            'origin' => ['name' => 'کشور سازنده', 'values' => ['ایران', 'چین']],
        ];

        $attrs = [];
        foreach ($defs as $slug => $def) {
            $attr = Attribute::query()->firstOrCreate(
                ['slug' => $slug],
                [
                    'name' => $def['name'],
                    'type' => 'select',
                    'is_filterable' => true,
                    'is_variant' => false,
                    'sort_order' => 0,
                ]
            );
            $attrs[$slug] = $attr;
            foreach ($def['values'] as $i => $value) {
                AttributeValue::query()->firstOrCreate(
                    ['attribute_id' => $attr->id, 'slug' => Str::slug($value).'-'.$slug],
                    ['value' => $value, 'sort_order' => $i]
                );
            }
        }

        $map = [
            'priz-houshmand' => [
                'warranty' => '۱۸ ماه آله',
                'connectivity' => 'وای‌فای',
                'color' => 'سفید',
                'power' => 'برق شهری',
                'origin' => 'چین',
            ],
            'ghalade-houshmand' => [
                'warranty' => '۱۲ ماه آله',
                'connectivity' => 'بلوتوث',
                'color' => 'مشکی',
                'power' => 'باتری داخلی',
                'origin' => 'چین',
            ],
            'ups-houshmand' => [
                'warranty' => '۱۸ ماه آله',
                'connectivity' => 'وای‌فای',
                'color' => 'مشکی',
                'power' => 'برق شهری',
                'origin' => 'چین',
            ],
            'switch-8port-gigabit' => [
                'warranty' => '۱۸ ماه آله',
                'connectivity' => 'اترنت',
                'color' => 'مشکی',
                'power' => 'برق شهری',
                'origin' => 'چین',
            ],
            'cctv-dome-2mp' => [
                'warranty' => '۱۲ ماه آله',
                'connectivity' => 'اترنت',
                'color' => 'سفید',
                'power' => 'PoE',
                'origin' => 'چین',
            ],
            'cable-cat6' => [
                'warranty' => '۱۲ ماه آله',
                'connectivity' => 'اترنت',
                'color' => 'طوسی',
                'origin' => 'ایران',
            ],
        ];

        foreach ($map as $slug => $specs) {
            $product = Product::query()->where('slug', $slug)->first();
            if (! $product) {
                continue;
            }

            foreach ($specs as $attrSlug => $valueLabel) {
                $attr = $attrs[$attrSlug];
                $value = AttributeValue::query()
                    ->where('attribute_id', $attr->id)
                    ->where('value', $valueLabel)
                    ->first();

                ProductAttribute::query()->updateOrCreate(
                    [
                        'product_id' => $product->id,
                        'attribute_id' => $attr->id,
                    ],
                    [
                        'attribute_value_id' => $value?->id,
                        'value_text' => $value ? null : $valueLabel,
                    ]
                );
            }

            // Extra free-text specs
            $extra = match ($slug) {
                'priz-houshmand' => ['حداکثر جریان' => '۱۶ آمپر', 'ولتاژ' => '۲۲۰ ولت'],
                'ups-houshmand' => ['ظرفیت تقریبی' => '۱۰۰۰VA', 'خروجی' => 'سینوسی تقریبی'],
                'switch-8port-gigabit' => ['تعداد پورت' => '۸', 'سرعت پورت' => '۱ گیگابیت'],
                'cctv-dome-2mp' => ['رزولوشن' => '۲ مگاپیکسل', 'دید در شب' => 'دارد'],
                'cable-cat6' => ['استاندارد' => 'Cat6', 'طول بسته' => '۱۰۰ متر'],
                default => [],
            };

            foreach ($extra as $name => $text) {
                $extraSlug = 'spec-'.Str::slug($name, '-', 'fa');
                if ($extraSlug === 'spec-' || $extraSlug === 'spec') {
                    $extraSlug = 'spec-'.substr(md5($name), 0, 8);
                }
                $attr = Attribute::query()->firstOrCreate(
                    ['slug' => $extraSlug],
                    [
                        'name' => $name,
                        'type' => 'text',
                        'is_filterable' => false,
                        'is_variant' => false,
                        'sort_order' => 50,
                    ]
                );
                ProductAttribute::query()->updateOrCreate(
                    ['product_id' => $product->id, 'attribute_id' => $attr->id],
                    ['attribute_value_id' => null, 'value_text' => $text]
                );
            }
        }
    }

    private function seedTagsAndRelated(): void
    {
        $tagDefs = [
            'smart-home' => 'خانه هوشمند',
            'network' => 'شبکه',
            'security' => 'امنیت',
            'power' => 'برق اضطراری',
            'accessory' => 'لوازم جانبی',
        ];

        $tags = [];
        foreach ($tagDefs as $slug => $name) {
            $tags[$slug] = ProductTag::query()->firstOrCreate(['slug' => $slug], ['name' => $name]);
        }

        $assign = [
            'priz-houshmand' => ['smart-home', 'power'],
            'ghalade-houshmand' => ['smart-home'],
            'ups-houshmand' => ['smart-home', 'power', 'network'],
            'switch-8port-gigabit' => ['network'],
            'cctv-dome-2mp' => ['security', 'network'],
            'cable-cat6' => ['network', 'accessory'],
        ];

        foreach ($assign as $slug => $tagSlugs) {
            $product = Product::query()->where('slug', $slug)->first();
            if (! $product) {
                continue;
            }
            $product->tags()->sync(
                collect($tagSlugs)->map(fn ($s) => $tags[$s]->id)->all()
            );
        }

        $relatedMap = [
            'priz-houshmand' => ['ups-houshmand', 'ghalade-houshmand'],
            'ups-houshmand' => ['switch-8port-gigabit', 'cable-cat6', 'priz-houshmand'],
            'switch-8port-gigabit' => ['cable-cat6', 'cctv-dome-2mp', 'ups-houshmand'],
            'cctv-dome-2mp' => ['cable-cat6', 'switch-8port-gigabit'],
            'cable-cat6' => ['switch-8port-gigabit', 'cctv-dome-2mp'],
            'ghalade-houshmand' => ['priz-houshmand'],
        ];

        foreach ($relatedMap as $slug => $relatedSlugs) {
            $product = Product::query()->where('slug', $slug)->first();
            if (! $product) {
                continue;
            }
            $sync = [];
            foreach ($relatedSlugs as $i => $rSlug) {
                $related = Product::query()->where('slug', $rSlug)->first();
                if ($related) {
                    $sync[$related->id] = ['sort_order' => $i];
                }
            }
            $product->relatedProducts()->sync($sync);
        }
    }

    private function seedReviewsAndQuestions(): void
    {
        $reviews = [
            'priz-houshmand' => [
                ['نرگس محمدی', 5, 'نصب آسان', 'تو کمتر از پنج دقیقه وصل شد به اپ. زمان‌بندی لامپ راهرو عالی کار می‌کنه.'],
                ['رضا کریمی', 4, 'کیفیت خوب', 'ساخت تمیزه. ای کاش گزارش مصرف دقیق‌تر بود ولی در کل راضیم.'],
                ['سارا احمدی', 5, null, 'برای کنترل بخاری برقی عالیه. پیشنهاد می‌کنم با UPS آله بگیرید.'],
            ],
            'ups-houshmand' => [
                ['مهندس پناهی', 5, 'نجات‌دهنده قطعی برق', 'تو قطعی‌های اخیر مودم و سوییچ و NVR روشن موند. اپ وضعیت باتری رو خوب نشون می‌ده.'],
                ['آتنا رضایی', 4, null, 'کمی سنگینه ولی عملکردش عالیه. با سوییچ ۸ پورت ترکیبش کردم.'],
            ],
            'switch-8port-gigabit' => [
                ['حسین نوری', 5, 'بی‌صدا و پایدار', 'برای چهار دوربین و دو اکسس‌پوینت کاملاً کافی بود.'],
                ['مینا کاظمی', 4, null, 'Plug and play واقعی. کابل Cat6 آله هم همراهش بگیرید.'],
            ],
            'cctv-dome-2mp' => [
                ['فروشگاه نور', 5, 'کیفیت تصویر خوب', 'شب‌ها هم تصویر قابل قبولی می‌ده. نصب سقفی راحت بود.'],
            ],
            'cable-cat6' => [
                ['تکنسین شبکه', 5, 'روکش مقاوم', 'برای بسترکشی دفتر استفاده کردیم، نویز کمی داشت.'],
            ],
            'ghalade-houshmand' => [
                ['الهام صادقی', 5, 'آرامش خاطر', 'محدوده امن حیاط رو تعریف کردم، هشدارها سر وقت میان.'],
            ],
        ];

        foreach ($reviews as $slug => $items) {
            $product = Product::query()->where('slug', $slug)->first();
            if (! $product) {
                continue;
            }

            foreach ($items as [$author, $rating, $title, $body]) {
                $exists = ProductReview::query()
                    ->where('product_id', $product->id)
                    ->where('author_name', $author)
                    ->where('body', $body)
                    ->exists();

                if ($exists) {
                    continue;
                }

                ProductReview::query()->create([
                    'product_id' => $product->id,
                    'user_id' => null,
                    'author_name' => $author,
                    'rating' => $rating,
                    'title' => $title,
                    'body' => $body,
                    'is_approved' => true,
                ]);
            }
        }

        $questions = [
            'priz-houshmand' => [
                ['علی موسوی', 'آیا با لامپ‌های LED کم‌مصرف سازگار است؟', 'بله، برای بارهای خانگی استاندارد و LED مناسب است. از اتصال همزمان چند وسیله پرمصرف خودداری کنید.'],
                ['مریم قاسمی', 'اپلیکیشن iOS هم دارد؟', 'بله، اپ آله برای اندروید و iOS در دسترس است.'],
            ],
            'ups-houshmand' => [
                ['بهرام جعفری', 'چقدر زمان بک‌آپ برای مودم و سوییچ می‌دهد؟', 'بسته به بار، معمولاً برای مودم + سوییچ کوچک بین ۳۰ تا ۹۰ دقیقه تخمین زده می‌شود.'],
            ],
            'cctv-dome-2mp' => [
                ['نیلوفر اکبری', 'برای فضای بیرونی مناسب است؟', 'مدل دام فعلی بیشتر برای فضای داخلی یا سقف‌پوشیده توصیه می‌شود.'],
            ],
        ];

        foreach ($questions as $slug => $items) {
            $product = Product::query()->where('slug', $slug)->first();
            if (! $product) {
                continue;
            }

            foreach ($items as [$author, $question, $answer]) {
                $exists = ProductQuestion::query()
                    ->where('product_id', $product->id)
                    ->where('question', $question)
                    ->exists();

                if ($exists) {
                    continue;
                }

                ProductQuestion::query()->create([
                    'product_id' => $product->id,
                    'user_id' => null,
                    'author_name' => $author,
                    'question' => $question,
                    'answer' => $answer,
                    'is_approved' => true,
                ]);
            }
        }
    }

    private function seedCoPurchaseOrders(): void
    {
        $customer = User::query()->firstOrCreate(
            ['mobile' => '09121112233'],
            [
                'name' => 'خریدار نمونه',
                'email' => 'demo-buyer@aale.local',
                'password' => 'password',
                'status' => 'active',
                'mobile_verified_at' => now(),
            ]
        );

        $bundles = [
            ['priz-houshmand', 'ups-houshmand'],
            ['priz-houshmand', 'ups-houshmand', 'cable-cat6'],
            ['ups-houshmand', 'switch-8port-gigabit', 'cable-cat6'],
            ['switch-8port-gigabit', 'cable-cat6'],
            ['switch-8port-gigabit', 'cable-cat6', 'cctv-dome-2mp'],
            ['cctv-dome-2mp', 'cable-cat6'],
            ['cctv-dome-2mp', 'switch-8port-gigabit'],
            ['ups-houshmand', 'cable-cat6'],
            ['ghalade-houshmand', 'priz-houshmand'],
            ['priz-houshmand', 'ghalade-houshmand'],
        ];

        foreach ($bundles as $i => $slugs) {
            $orderNumber = 'DEMO-FBT-'.str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT);

            if (Order::query()->where('order_number', $orderNumber)->exists()) {
                continue;
            }

            $products = Product::query()->whereIn('slug', $slugs)->get()->keyBy('slug');
            if ($products->count() !== count($slugs)) {
                continue;
            }

            $subtotal = 0;
            $lines = [];
            foreach ($slugs as $slug) {
                $p = $products[$slug];
                $price = $p->finalPrice();
                $qty = 1;
                $lineTotal = $price * $qty;
                $subtotal += $lineTotal;
                $lines[] = [$p, $qty, $price, $lineTotal];
            }

            $order = Order::query()->create([
                'order_number' => $orderNumber,
                'user_id' => $customer->id,
                'status' => OrderStatus::Delivered,
                'payment_status' => PaymentStatus::Paid,
                'subtotal' => $subtotal,
                'discount_amount' => 0,
                'shipping_amount' => 0,
                'total_amount' => $subtotal,
                'currency' => 'IRR',
                'shipping_method_name' => 'ارسال نمونه',
                'payment_method_name' => 'تست',
                'payment_method_type' => 'manual',
                'paid_at' => now()->subDays(10 - $i),
            ]);

            foreach ($lines as [$p, $qty, $price, $lineTotal]) {
                OrderItem::query()->create([
                    'order_id' => $order->id,
                    'product_id' => $p->id,
                    'product_variant_id' => null,
                    'product_name' => $p->name,
                    'product_sku' => $p->sku,
                    'variant_name' => null,
                    'quantity' => $qty,
                    'unit_price' => $price,
                    'discount_amount' => 0,
                    'total_price' => $lineTotal,
                    'product_snapshot' => [
                        'slug' => $p->slug,
                        'name' => $p->name,
                    ],
                ]);
            }
        }
    }
}
