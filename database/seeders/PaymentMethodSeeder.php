<?php

namespace Database\Seeders;

use App\Modules\Payments\Enums\PaymentMethodType;
use App\Modules\Payments\Models\PaymentMethod;
use Illuminate\Database\Seeder;

class PaymentMethodSeeder extends Seeder
{
    public function run(): void
    {
        PaymentMethod::query()->updateOrCreate(
            ['code' => 'online'],
            [
                'name' => 'پرداخت آنلاین',
                'type' => PaymentMethodType::Online,
                'description' => 'پرداخت امن از طریق درگاه زرین‌پال',
                'is_active' => true,
                'sort_order' => 1,
                'instructions' => 'پس از ثبت سفارش به درگاه بانکی منتقل می‌شوید و مبلغ را آنلاین پرداخت می‌کنید.',
            ]
        );

        PaymentMethod::query()->updateOrCreate(
            ['code' => 'card_transfer'],
            [
                'name' => 'کارت به کارت',
                'type' => PaymentMethodType::CardTransfer,
                'description' => 'واریز مبلغ به کارت بانکی فروشگاه',
                'is_active' => true,
                'sort_order' => 2,
                'bank_name' => 'بانک ملی',
                'account_holder' => 'آله مارکت',
                'card_number' => '',
                'account_number' => '',
                'sheba' => '',
                'instructions' => 'مبلغ سفارش را کارت‌به‌کارت کنید و ۴ رقم آخر کارت مبدأ یا کد پیگیری را ثبت نمایید. پس از تأیید مالی، سفارش پردازش می‌شود.',
            ]
        );

        PaymentMethod::query()->updateOrCreate(
            ['code' => 'cash'],
            [
                'name' => 'پرداخت نقدی',
                'type' => PaymentMethodType::Cash,
                'description' => 'پرداخت هنگام تحویل یا هماهنگی با واحد مالی',
                'is_active' => true,
                'sort_order' => 3,
                'finance_phone' => '',
                'instructions' => 'پس از ثبت سفارش، برای هماهنگی پرداخت نقدی با واحد مالی تماس بگیرید. سفارش پس از تأیید پرداخت پردازش می‌شود.',
            ]
        );
    }
}
