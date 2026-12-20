<?php

namespace App\Modules\Orders\Models;

use App\Models\User;
use App\Modules\Discounts\Models\Coupon;
use App\Modules\Inventory\Models\StockReservation;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Enums\PaymentStatus;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Models\PaymentMethod;
use App\Modules\Shipping\Models\ShippingMethod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    protected $fillable = [
        'order_number',
        'user_id',
        'status',
        'payment_status',
        'subtotal',
        'discount_amount',
        'shipping_amount',
        'total_amount',
        'currency',
        'coupon_id',
        'coupon_code',
        'shipping_method_id',
        'shipping_method_name',
        'shipping_tracking_code',
        'shipping_courier_phone',
        'payment_method_id',
        'payment_method_name',
        'payment_method_type',
        'payment_reference',
        'payment_note',
        'payment_reported_at',
        'notes',
        'paid_at',
        'cancelled_at',
        'customer_hidden_at',
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'status' => OrderStatus::class,
            'payment_status' => PaymentStatus::class,
            'subtotal' => 'integer',
            'discount_amount' => 'integer',
            'shipping_amount' => 'integer',
            'total_amount' => 'integer',
            'coupon_id' => 'integer',
            'shipping_method_id' => 'integer',
            'payment_method_id' => 'integer',
            'payment_reported_at' => 'datetime',
            'paid_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'customer_hidden_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function shippingMethod(): BelongsTo
    {
        return $this->belongsTo(ShippingMethod::class);
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function address(): HasOne
    {
        return $this->hasOne(OrderAddress::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('created_at');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function stockReservations(): HasMany
    {
        return $this->hasMany(StockReservation::class);
    }

    public function isDraft(): bool
    {
        return $this->status === OrderStatus::Draft;
    }

    public function isAwaitingPayment(): bool
    {
        return $this->status === OrderStatus::PendingPayment
            && $this->payment_status !== PaymentStatus::Paid
            && $this->paid_at === null;
    }

    public function isAwaitingPaymentReview(): bool
    {
        return $this->status === OrderStatus::PaymentReview
            && $this->payment_status !== PaymentStatus::Paid
            && $this->paid_at === null;
    }

    public function isResumableCheckout(): bool
    {
        return $this->isDraft()
            && $this->payment_status !== PaymentStatus::Paid
            && $this->paid_at === null
            && $this->cancelled_at === null
            && $this->customer_hidden_at === null;
    }

    public function isHiddenFromCustomer(): bool
    {
        return $this->customer_hidden_at !== null;
    }

    public function scopeVisibleToCustomer($query)
    {
        return $query->whereNull('customer_hidden_at');
    }

    public function usesOnlinePayment(): bool
    {
        return $this->payment_method_type === 'online'
            || ($this->payment_method_type === null && $this->isAwaitingPayment());
    }

    public function usesPostalShipping(): bool
    {
        $code = strtolower((string) ($this->shippingMethod?->code ?: ''));
        $name = (string) ($this->shipping_method_name ?: '');

        return str_contains($code, 'post')
            || str_contains($name, 'پست');
    }

    public function usesCourierShipping(): bool
    {
        $code = strtolower((string) ($this->shippingMethod?->code ?: ''));
        $name = (string) ($this->shipping_method_name ?: '');

        return str_contains($code, 'peyk')
            || str_contains($code, 'courier')
            || str_contains($code, 'motor')
            || str_contains($name, 'پیک');
    }

    /**
     * Short dispatch snippet for shipped SMS (kept under one SMS segment).
     */
    public function shippingDispatchSmsToken(): string
    {
        if ($this->usesPostalShipping() && filled($this->shipping_tracking_code)) {
            return 'پیگیری:'.trim((string) $this->shipping_tracking_code);
        }

        if ($this->usesCourierShipping() && filled($this->shipping_courier_phone)) {
            return 'پیک:'.trim((string) $this->shipping_courier_phone);
        }

        return 'آله';
    }
}