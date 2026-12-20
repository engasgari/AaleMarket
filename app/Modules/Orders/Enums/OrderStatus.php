<?php

namespace App\Modules\Orders\Enums;

enum OrderStatus: string
{
    case Draft = 'draft';
    case PendingPayment = 'pending_payment';
    case PaymentReview = 'payment_review';
    case Paid = 'paid';
    case Processing = 'processing';
    case PreparingShipment = 'preparing_shipment';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'پیش‌نویس — تأیید و پرداخت',
            self::PendingPayment => 'در انتظار پرداخت',
            self::PaymentReview => 'در انتظار تأیید پرداخت',
            self::Paid => 'پرداخت‌شده',
            self::Processing => 'در حال پردازش',
            self::PreparingShipment => 'آماده‌سازی ارسال',
            self::Shipped => 'ارسال‌شده',
            self::Delivered => 'تحویل‌شده',
            self::Cancelled => 'لغو شده',
            self::Refunded => 'مرجوعی',
        };
    }
}