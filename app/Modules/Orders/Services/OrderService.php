<?php

namespace App\Modules\Orders\Services;

use App\Models\User;
use App\Modules\Cart\Models\Cart;
use App\Modules\Cart\Services\CartService;
use App\Modules\Customers\Models\CustomerAddress;
use App\Modules\Discounts\Models\CouponUsage;
use App\Modules\Discounts\Services\CouponService;
use App\Modules\Inventory\Services\InventoryService;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Enums\PaymentStatus as OrderPaymentStatus;
use App\Modules\Catalog\Models\Product;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderAddress;
use App\Modules\Orders\Models\OrderItem;
use App\Modules\Orders\Models\OrderStatusHistory;
use App\Modules\Notifications\Services\SmsService;
use App\Modules\Payments\Enums\PaymentMethodType;
use App\Modules\Payments\Services\PaymentMethodService;
use App\Modules\Shipping\Services\ShippingService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class OrderService
{
    public function __construct(
        private CartService $cartService,
        private CouponService $couponService,
        private ShippingService $shippingService,
        private InventoryService $inventory,
        private PaymentMethodService $paymentMethods,
    ) {}

    /**
     * @param  array{
     *     customer_address_id?: int|null,
     *     recipient_name?: string,
     *     recipient_mobile?: string,
     *     province?: string,
     *     city?: string,
     *     postal_code?: string,
     *     address?: string,
     *     shipping_method_id: int,
     *     payment_method_id?: int|null,
     *     defer_payment?: bool,
     *     payment_reference?: string|null,
     *     payment_note?: string|null,
     *     cash_acknowledged?: bool,
     *     coupon_code?: string|null,
     *     notes?: string|null,
     *     client_token?: string|null,
     * }  $input
     */
    /**
     * Keep one draft order per user in sync with the current cart (no stock reserve).
     * Returns null when the cart is empty (and removes any leftover draft).
     *
     * @param  array{
     *     customer_address_id?: int|null,
     *     recipient_name?: string,
     *     recipient_mobile?: string,
     *     province?: string,
     *     city?: string,
     *     postal_code?: string,
     *     address?: string,
     *     shipping_method_id?: int|null,
     *     payment_method_id?: int|null,
     *     coupon_code?: string|null,
     *     notes?: string|null,
     * }  $partial
     */
    public function syncDraftFromCart(User $user, array $partial = []): ?Order
    {
        $cart = $this->cartService->getOrCreateForUser($user);
        $cart->load(['items.product', 'items.productVariant']);

        $draft = Order::query()
            ->where('user_id', $user->id)
            ->where('status', OrderStatus::Draft)
            ->whereNull('customer_hidden_at')
            ->first();

        if ($this->cartService->isEmpty($cart)) {
            if ($draft) {
                $draft->items()->delete();
                $draft->address()?->delete();
                $draft->delete();
            }

            return null;
        }

        $this->cartService->refreshLinePrices($cart);
        $cart->refresh()->load(['items.product', 'items.productVariant']);

        return DB::transaction(function () use ($user, $cart, $draft, $partial) {
            $subtotal = $this->cartService->subtotal($cart);
            $discountAmount = 0;
            $coupon = null;
            $couponCode = isset($partial['coupon_code']) ? trim((string) $partial['coupon_code']) : ($draft?->coupon_code);

            if (is_string($couponCode) && $couponCode !== '') {
                try {
                    $couponResult = $this->couponService->validateAndCalculate(
                        $couponCode,
                        $user,
                        $subtotal,
                        $cart->items,
                    );
                    $coupon = $couponResult['coupon'];
                    $discountAmount = $couponResult['discount_amount'];
                } catch (ValidationException) {
                    $coupon = null;
                    $discountAmount = 0;
                    $couponCode = null;
                }
            } else {
                $couponCode = null;
            }

            $afterDiscount = max(0, $subtotal - $discountAmount);
            $shippingAmount = 0;
            $shippingMethodId = isset($partial['shipping_method_id'])
                ? (int) $partial['shipping_method_id']
                : ($draft?->shipping_method_id ? (int) $draft->shipping_method_id : null);
            $shippingMethodName = $draft?->shipping_method_name;

            if ($shippingMethodId) {
                try {
                    $quote = $this->shippingService->quote($shippingMethodId, $afterDiscount);
                    $shippingAmount = $quote['price'];
                    $shippingMethodId = $quote['method']->id;
                    $shippingMethodName = $quote['method']->name;
                } catch (ValidationException) {
                    $shippingMethodId = null;
                    $shippingMethodName = null;
                    $shippingAmount = 0;
                }
            }

            $paymentMethodId = isset($partial['payment_method_id'])
                ? (int) $partial['payment_method_id']
                : ($draft?->payment_method_id ? (int) $draft->payment_method_id : null);
            $paymentMethodName = $draft?->payment_method_name;
            $paymentMethodType = $draft?->payment_method_type;

            if ($paymentMethodId) {
                try {
                    $paymentMethod = $this->paymentMethods->findActive($paymentMethodId);
                    $paymentMethodId = $paymentMethod->id;
                    $paymentMethodName = $paymentMethod->name;
                    $paymentMethodType = $paymentMethod->type->value;
                } catch (ValidationException) {
                    $paymentMethodId = null;
                    $paymentMethodName = null;
                    $paymentMethodType = null;
                }
            }

            $totalAmount = $afterDiscount + $shippingAmount;
            $notes = array_key_exists('notes', $partial)
                ? ($partial['notes'] ?: null)
                : $draft?->notes;

            if (! $draft) {
                $draft = Order::query()->create([
                    'order_number' => $this->generateOrderNumber(),
                    'user_id' => $user->id,
                    'status' => OrderStatus::Draft,
                    'payment_status' => OrderPaymentStatus::Pending,
                    'subtotal' => $subtotal,
                    'discount_amount' => $discountAmount,
                    'shipping_amount' => $shippingAmount,
                    'total_amount' => $totalAmount,
                    'currency' => config('aale.currency', 'IRR'),
                    'coupon_id' => $coupon?->id,
                    'coupon_code' => $coupon?->code ?? $couponCode,
                    'shipping_method_id' => $shippingMethodId,
                    'shipping_method_name' => $shippingMethodName,
                    'payment_method_id' => $paymentMethodId,
                    'payment_method_name' => $paymentMethodName,
                    'payment_method_type' => $paymentMethodType,
                    'notes' => $notes,
                ]);

                OrderStatusHistory::query()->create([
                    'order_id' => $draft->id,
                    'from_status' => null,
                    'to_status' => OrderStatus::Draft->value,
                    'note' => 'پیش‌نویس سفارش از سبد خرید — در انتظار تأیید و پرداخت',
                    'user_id' => $user->id,
                    'created_at' => now(),
                ]);
            } else {
                $draft->forceFill([
                    'subtotal' => $subtotal,
                    'discount_amount' => $discountAmount,
                    'shipping_amount' => $shippingAmount,
                    'total_amount' => $totalAmount,
                    'coupon_id' => $coupon?->id,
                    'coupon_code' => $coupon?->code ?? $couponCode,
                    'shipping_method_id' => $shippingMethodId,
                    'shipping_method_name' => $shippingMethodName,
                    'payment_method_id' => $paymentMethodId,
                    'payment_method_name' => $paymentMethodName,
                    'payment_method_type' => $paymentMethodType,
                    'notes' => $notes,
                ])->save();
            }

            $this->replaceDraftItemsFromCart($draft, $cart);
            $this->syncDraftAddress($draft, $user, $partial);

            return $draft->fresh(['items', 'address']);
        });
    }

    /**
     * Re-apply live product prices onto a draft order (and its source cart).
     *
     * @return array{changed: bool, old_total: int, new_total: int, order: Order}
     */
    public function refreshDraftPrices(Order $order): array
    {
        if (! $order->isDraft()) {
            return [
                'changed' => false,
                'old_total' => (int) $order->total_amount,
                'new_total' => (int) $order->total_amount,
                'order' => $order,
            ];
        }

        $oldTotal = (int) $order->total_amount;
        $user = $order->user;
        $refreshed = $this->syncDraftFromCart($user, [
            'shipping_method_id' => $order->shipping_method_id,
            'payment_method_id' => $order->payment_method_id,
            'coupon_code' => $order->coupon_code,
            'notes' => $order->notes,
        ]);

        if (! $refreshed) {
            return [
                'changed' => false,
                'old_total' => $oldTotal,
                'new_total' => $oldTotal,
                'order' => $order->fresh(['items', 'address']) ?? $order,
            ];
        }

        $newTotal = (int) $refreshed->total_amount;

        return [
            'changed' => $oldTotal !== $newTotal,
            'old_total' => $oldTotal,
            'new_total' => $newTotal,
            'order' => $refreshed,
        ];
    }

    public function findUserDraft(User $user): ?Order
    {
        return Order::query()
            ->where('user_id', $user->id)
            ->where('status', OrderStatus::Draft)
            ->whereNull('customer_hidden_at')
            ->with(['items', 'address'])
            ->first();
    }

    /**
     * Rebuild the user cart from a resumable draft (used after login / empty cart).
     */
    public function restoreCartFromDraft(Order $order, User $user): void
    {
        if ($order->user_id !== $user->id || ! $order->isResumableCheckout()) {
            throw ValidationException::withMessages([
                'order' => 'این پیش‌نویس قابل ادامه نیست.',
            ]);
        }

        $order->loadMissing(['items']);
        $cart = $this->cartService->getOrCreateForUser($user);
        $this->cartService->clearItems($cart);

        foreach ($order->items as $item) {
            if (! $item->product_id) {
                continue;
            }

            try {
                $this->cartService->addItem(
                    (int) $item->product_id,
                    max(1, (int) $item->quantity),
                    $item->product_variant_id ? (int) $item->product_variant_id : null,
                    $cart,
                );
            } catch (ValidationException) {
                // Skip unavailable lines; refreshDraftPrices will drop them next.
            }
        }

        $this->cartService->refreshLinePrices($cart);
    }

    public function createFromCart(User $user, array $input): Order
    {
        $lock = Cache::lock('order:create:user:'.$user->id, 10);

        if (! $lock->get()) {
            throw ValidationException::withMessages([
                'order' => 'لطفاً چند ثانیه صبر کنید و دوباره تلاش کنید.',
            ]);
        }

        try {
            if (! empty($input['client_token']) && Schema::hasColumn('orders', 'client_token')) {
                $existing = Order::query()
                    ->where('user_id', $user->id)
                    ->where('client_token', $input['client_token'])
                    ->where('status', '!=', OrderStatus::Draft)
                    ->first();

                if ($existing) {
                    return $existing->load(['items', 'address']);
                }
            }

            return DB::transaction(function () use ($user, $input) {
                $cart = $this->cartService->getOrCreateForUser($user);
                $cart->load(['items.product', 'items.productVariant']);

                if ($this->cartService->isEmpty($cart)) {
                    throw ValidationException::withMessages([
                        'cart' => 'سبد خرید خالی است.',
                    ]);
                }

                $this->cartService->refreshLinePrices($cart);
                $cart->refresh()->load(['items.product', 'items.productVariant']);
                $this->cartService->assertHasStock($cart);

                $subtotal = $this->cartService->subtotal($cart);
                $minOrder = (int) config('aale.min_order_amount', 0);

                if ($minOrder > 0 && $subtotal < $minOrder) {
                    throw ValidationException::withMessages([
                        'cart' => 'حداقل مبلغ سفارش '.number_format($minOrder).' '.config('aale.currency_label').' است.',
                    ]);
                }

                $discountAmount = 0;
                $coupon = null;
                $couponCode = isset($input['coupon_code']) ? trim((string) $input['coupon_code']) : null;

                if ($couponCode !== null && $couponCode !== '') {
                    $couponResult = $this->couponService->validateAndCalculate(
                        $couponCode,
                        $user,
                        $subtotal,
                        $cart->items,
                    );
                    $coupon = $couponResult['coupon'];
                    $discountAmount = $couponResult['discount_amount'];
                }

                $afterDiscount = max(0, $subtotal - $discountAmount);
                $shippingQuote = $this->shippingService->quote((int) $input['shipping_method_id'], $afterDiscount);
                $shippingAmount = $shippingQuote['price'];
                $totalAmount = $afterDiscount + $shippingAmount;

                $deferPayment = ! empty($input['defer_payment']);
                $paymentMethod = null;
                if ($deferPayment) {
                    $paymentFields = [
                        'status' => OrderStatus::PendingPayment,
                        'payment_reference' => null,
                        'payment_note' => null,
                        'payment_reported_at' => null,
                        'history_note' => 'ثبت سفارش — در انتظار انتخاب روش پرداخت',
                    ];
                } else {
                    $paymentMethod = $this->paymentMethods->findActive((int) ($input['payment_method_id'] ?? 0));
                    $paymentFields = $this->resolvePaymentFields($paymentMethod, $input);
                }

                $addressData = $this->resolveAddress($user, $input);

                $draft = Order::query()
                    ->where('user_id', $user->id)
                    ->where('status', OrderStatus::Draft)
                    ->whereNull('customer_hidden_at')
                    ->lockForUpdate()
                    ->first();

                $orderData = [
                    'user_id' => $user->id,
                    'status' => $paymentFields['status'],
                    'payment_status' => OrderPaymentStatus::Pending,
                    'subtotal' => $subtotal,
                    'discount_amount' => $discountAmount,
                    'shipping_amount' => $shippingAmount,
                    'total_amount' => $totalAmount,
                    'currency' => config('aale.currency', 'IRR'),
                    'coupon_id' => $coupon?->id,
                    'coupon_code' => $coupon?->code,
                    'shipping_method_id' => $shippingQuote['method']->id,
                    'shipping_method_name' => $shippingQuote['method']->name,
                    'payment_method_id' => $paymentMethod?->id,
                    'payment_method_name' => $paymentMethod?->name,
                    'payment_method_type' => $paymentMethod?->type->value,
                    'payment_reference' => $paymentFields['payment_reference'],
                    'payment_note' => $paymentFields['payment_note'],
                    'payment_reported_at' => $paymentFields['payment_reported_at'],
                    'notes' => $input['notes'] ?? null,
                    'cancelled_at' => null,
                ];

                if (! empty($input['client_token']) && Schema::hasColumn('orders', 'client_token')) {
                    $orderData['client_token'] = $input['client_token'];
                }

                if ($draft) {
                    $fromStatus = $draft->status?->value;
                    $draft->forceFill($orderData)->save();
                    $order = $draft;
                    $this->replaceDraftItemsFromCart($order, $cart);
                    $order->address()->delete();
                    OrderAddress::query()->create([
                        'order_id' => $order->id,
                        ...$addressData,
                    ]);
                } else {
                    $orderData['order_number'] = $this->generateOrderNumber();
                    $order = Order::query()->create($orderData);

                    foreach ($cart->items as $cartItem) {
                        $this->createOrderItemFromCartItem($order, $cartItem);
                    }

                    OrderAddress::query()->create([
                        'order_id' => $order->id,
                        ...$addressData,
                    ]);
                    $fromStatus = null;
                }

                foreach ($cart->items as $cartItem) {
                    $this->inventory->reserveForSale(
                        (int) $cartItem->product_id,
                        (int) $cartItem->quantity,
                        $cartItem->product_variant_id ? (int) $cartItem->product_variant_id : null,
                        null,
                        (int) $order->id,
                    );
                }

                if ($coupon) {
                    CouponUsage::query()->create([
                        'coupon_id' => $coupon->id,
                        'user_id' => $user->id,
                        'order_id' => $order->id,
                        'discount_amount' => $discountAmount,
                        'created_at' => now(),
                    ]);
                }

                OrderStatusHistory::query()->create([
                    'order_id' => $order->id,
                    'from_status' => $fromStatus,
                    'to_status' => $order->status->value,
                    'note' => $paymentFields['history_note'],
                    'user_id' => $user->id,
                    'created_at' => now(),
                ]);

                $this->cartService->clearItems($cart);

                return $order->load(['items', 'address']);
            });
        } finally {
            $lock->release();
        }
    }

    /**
     * Apply a payment method to an order that is awaiting payment selection/completion.
     *
     * @param  array{
     *     payment_method_id: int,
     *     payment_reference?: string|null,
     *     payment_note?: string|null,
     *     cash_acknowledged?: bool,
     * }  $input
     */
    public function applyPaymentMethod(Order $order, User $user, array $input): Order
    {
        if ($order->user_id !== $user->id) {
            throw ValidationException::withMessages([
                'order' => 'دسترسی به این سفارش مجاز نیست.',
            ]);
        }

        if (! $order->isAwaitingPayment()) {
            throw ValidationException::withMessages([
                'order' => 'این سفارش قابل پرداخت نیست.',
            ]);
        }

        $paymentMethod = $this->paymentMethods->findActive((int) ($input['payment_method_id'] ?? 0));
        $paymentFields = $this->resolvePaymentFields($paymentMethod, $input);

        if ($paymentMethod->isOnline()) {
            $paymentFields['history_note'] = 'انتخاب روش پرداخت — آنلاین';
        } elseif ($paymentMethod->isCardTransfer()) {
            $paymentFields['history_note'] = 'اعلام کارت به کارت';
        } elseif ($paymentMethod->isCash()) {
            $paymentFields['history_note'] = 'انتخاب پرداخت نقدی';
        }

        $fromStatus = $order->status?->value;

        $order->forceFill([
            'status' => $paymentFields['status'],
            'payment_method_id' => $paymentMethod->id,
            'payment_method_name' => $paymentMethod->name,
            'payment_method_type' => $paymentMethod->type->value,
            'payment_reference' => $paymentFields['payment_reference'],
            'payment_note' => $paymentFields['payment_note'],
            'payment_reported_at' => $paymentFields['payment_reported_at'],
        ])->save();

        OrderStatusHistory::query()->create([
            'order_id' => $order->id,
            'from_status' => $fromStatus,
            'to_status' => $order->status->value,
            'note' => $paymentFields['history_note'],
            'user_id' => $user->id,
            'created_at' => now(),
        ]);

        return $order->fresh(['items', 'address']);
    }

    public function markPaid(Order $order, ?int $userId = null, ?string $note = null): void
    {
        if ($order->status === OrderStatus::Paid) {
            return;
        }

        $fromStatus = $order->status;
        $order->forceFill([
            'status' => OrderStatus::Paid,
            'payment_status' => OrderPaymentStatus::Paid,
            'paid_at' => now(),
        ])->save();

        OrderStatusHistory::query()->create([
            'order_id' => $order->id,
            'from_status' => $fromStatus?->value,
            'to_status' => OrderStatus::Paid->value,
            'note' => $note ?? 'پرداخت موفق',
            'user_id' => $userId,
            'created_at' => now(),
        ]);

        $order->load('stockReservations');
        foreach ($order->stockReservations()->where('status', 'active')->get() as $reservation) {
            $this->inventory->consumeReservation($reservation);
        }

        $this->notifyOrderPaid($order);
    }

    public function updateOrderItemQuantity(Order $order, int $itemId, int $quantity, ?int $userId = null): Order
    {
        $item = $order->items()->whereKey($itemId)->firstOrFail();

        if ($quantity < 1) {
            return $this->removeOrderItem($order, $itemId, $userId);
        }

        $oldQty = (int) $item->quantity;
        $item->forceFill([
            'quantity' => $quantity,
            'total_price' => (int) $item->unit_price * $quantity,
        ])->save();

        $this->recalculateOrderTotals($order);

        OrderStatusHistory::query()->create([
            'order_id' => $order->id,
            'from_status' => $order->status->value,
            'to_status' => $order->status->value,
            'note' => sprintf('تغییر تعداد «%s» از %d به %d', $item->product_name, $oldQty, $quantity),
            'user_id' => $userId,
            'created_at' => now(),
        ]);

        return $order->fresh(['items', 'address', 'user', 'shippingMethod', 'statusHistories']);
    }

    public function removeOrderItem(Order $order, int $itemId, ?int $userId = null): Order
    {
        if ($order->items()->count() <= 1) {
            throw ValidationException::withMessages([
                'items' => 'سفارش باید حداقل یک آیتم داشته باشد.',
            ]);
        }

        $item = $order->items()->whereKey($itemId)->firstOrFail();
        $name = $item->product_name;
        $item->delete();

        $this->recalculateOrderTotals($order);

        OrderStatusHistory::query()->create([
            'order_id' => $order->id,
            'from_status' => $order->status->value,
            'to_status' => $order->status->value,
            'note' => 'حذف آیتم: '.$name,
            'user_id' => $userId,
            'created_at' => now(),
        ]);

        return $order->fresh(['items', 'address', 'user', 'shippingMethod', 'statusHistories']);
    }

    public function addProductToOrder(Order $order, int $productId, int $quantity = 1, ?int $userId = null): Order
    {
        $quantity = max(1, $quantity);
        $product = Product::query()->findOrFail($productId);
        $unitPrice = $product->finalPrice();

        $existing = $order->items()
            ->where('product_id', $product->id)
            ->whereNull('product_variant_id')
            ->first();

        if ($existing) {
            return $this->updateOrderItemQuantity(
                $order,
                (int) $existing->id,
                (int) $existing->quantity + $quantity,
                $userId,
            );
        }

        OrderItem::query()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_variant_id' => null,
            'product_name' => $product->name,
            'product_sku' => $product->sku ?? '',
            'variant_name' => null,
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'discount_amount' => 0,
            'total_price' => $unitPrice * $quantity,
            'product_snapshot' => [
                'product_id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'added_by_admin' => true,
            ],
        ]);

        $this->recalculateOrderTotals($order);

        OrderStatusHistory::query()->create([
            'order_id' => $order->id,
            'from_status' => $order->status->value,
            'to_status' => $order->status->value,
            'note' => sprintf('افزودن آیتم «%s» × %d', $product->name, $quantity),
            'user_id' => $userId,
            'created_at' => now(),
        ]);

        return $order->fresh(['items', 'address', 'user', 'shippingMethod', 'statusHistories']);
    }

    public function recalculateOrderTotals(Order $order): Order
    {
        $order->load('items');
        $subtotal = (int) $order->items->sum('total_price');
        $discount = (int) $order->discount_amount;
        $shipping = (int) $order->shipping_amount;
        $total = max(0, $subtotal - $discount + $shipping);

        $order->forceFill([
            'subtotal' => $subtotal,
            'total_amount' => $total,
        ])->save();

        return $order;
    }

    /**
     * @param  array{shipping_tracking_code?: string|null, shipping_courier_phone?: string|null}  $dispatch
     */
    public function changeStatus(
        Order $order,
        OrderStatus $toStatus,
        ?int $userId = null,
        ?string $note = null,
        array $dispatch = [],
    ): Order {
        $fromStatus = $order->status;

        if ($fromStatus === $toStatus) {
            return $order;
        }

        $order->loadMissing('shippingMethod');

        $payload = ['status' => $toStatus];

        if ($toStatus === OrderStatus::Shipped) {
            if ($order->usesPostalShipping()) {
                $tracking = trim((string) ($dispatch['shipping_tracking_code'] ?? ''));
                if ($tracking === '') {
                    throw ValidationException::withMessages([
                        'shippingTrackingCode' => 'برای ارسال پستی، کد پیگیری پست را وارد کنید.',
                    ]);
                }
                $payload['shipping_tracking_code'] = mb_substr($tracking, 0, 120);
                $payload['shipping_courier_phone'] = null;
            } elseif ($order->usesCourierShipping()) {
                $phone = preg_replace('/\D+/', '', (string) ($dispatch['shipping_courier_phone'] ?? '')) ?: '';
                if (preg_match('/^09\d{9}$/', $phone) !== 1) {
                    throw ValidationException::withMessages([
                        'shippingCourierPhone' => 'برای پیک موتوری، شماره موبایل پیک را به‌صورت 09xxxxxxxxx وارد کنید.',
                    ]);
                }
                $payload['shipping_courier_phone'] = $phone;
                $payload['shipping_tracking_code'] = null;
            }
        }

        $order->forceFill($payload)->save();

        OrderStatusHistory::query()->create([
            'order_id' => $order->id,
            'from_status' => $fromStatus->value,
            'to_status' => $toStatus->value,
            'note' => $note ?: 'تغییر وضعیت',
            'user_id' => $userId,
            'created_at' => now(),
        ]);

        if ($toStatus === OrderStatus::Shipped && $fromStatus !== OrderStatus::Shipped) {
            $this->notifyOrderShipped($order->fresh(['shippingMethod', 'address', 'user']));
        }

        return $order->fresh(['items', 'address', 'user', 'shippingMethod']);
    }

    private function notifyOrderPaid(Order $order): void
    {
        try {
            app(SmsService::class)->sendOrderPaid($order);
        } catch (Throwable $e) {
            Log::warning('Order paid SMS failed', [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function notifyOrderShipped(Order $order): void
    {
        try {
            app(SmsService::class)->sendOrderShipped($order);
        } catch (Throwable $e) {
            Log::warning('Order shipped SMS failed', [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function confirmManualPayment(Order $order, ?int $userId = null, ?string $note = null): void
    {
        if (! $order->isAwaitingPaymentReview() && ! (
            $order->isAwaitingPayment()
            && in_array($order->payment_method_type, [
                PaymentMethodType::Cash->value,
                PaymentMethodType::CardTransfer->value,
            ], true)
        )) {
            throw ValidationException::withMessages([
                'order' => 'این سفارش برای تأیید پرداخت دستی مناسب نیست.',
            ]);
        }

        $this->markPaid($order, $userId, $note ?? 'تأیید پرداخت دستی توسط مدیر');
    }

    /**
     * @param  array{payment_reference?: string|null, payment_note?: string|null, cash_acknowledged?: bool}  $input
     * @return array{
     *     status: OrderStatus,
     *     payment_reference: string|null,
     *     payment_note: string|null,
     *     payment_reported_at: \Illuminate\Support\Carbon|null,
     *     history_note: string
     * }
     */
    private function resolvePaymentFields(\App\Modules\Payments\Models\PaymentMethod $method, array $input): array
    {
        $note = isset($input['payment_note']) ? trim((string) $input['payment_note']) : null;
        $note = $note !== '' ? $note : null;

        if ($method->isOnline()) {
            return [
                'status' => OrderStatus::PendingPayment,
                'payment_reference' => null,
                'payment_note' => $note,
                'payment_reported_at' => null,
                'history_note' => 'ثبت سفارش — پرداخت آنلاین',
            ];
        }

        if ($method->isCardTransfer()) {
            $reference = trim((string) ($input['payment_reference'] ?? ''));

            if (mb_strlen($reference) < 4) {
                throw ValidationException::withMessages([
                    'paymentReference' => 'کد پیگیری یا ۴ رقم آخر کارت مبدأ را وارد کنید.',
                ]);
            }

            return [
                'status' => OrderStatus::PaymentReview,
                'payment_reference' => $reference,
                'payment_note' => $note,
                'payment_reported_at' => now(),
                'history_note' => 'ثبت سفارش — اعلام کارت به کارت',
            ];
        }

        if ($method->isCash()) {
            if (empty($input['cash_acknowledged'])) {
                throw ValidationException::withMessages([
                    'cashAcknowledged' => 'برای پرداخت نقدی باید شرایط را تأیید کنید.',
                ]);
            }

            return [
                'status' => OrderStatus::PaymentReview,
                'payment_reference' => null,
                'payment_note' => $note,
                'payment_reported_at' => now(),
                'history_note' => 'ثبت سفارش — پرداخت نقدی',
            ];
        }

        throw ValidationException::withMessages([
            'payment_method_id' => 'نوع روش پرداخت پشتیبانی نمی‌شود.',
        ]);
    }

    public function markPaymentFailed(Order $order, ?int $userId = null, ?string $note = null): void
    {
        if ($order->payment_status === OrderPaymentStatus::Paid) {
            return;
        }

        $fromStatus = $order->status;
        $order->forceFill([
            'payment_status' => OrderPaymentStatus::Failed,
            'status' => OrderStatus::Cancelled,
            'cancelled_at' => now(),
        ])->save();

        OrderStatusHistory::query()->create([
            'order_id' => $order->id,
            'from_status' => $fromStatus?->value,
            'to_status' => OrderStatus::Cancelled->value,
            'note' => $note ?? 'پرداخت ناموفق',
            'user_id' => $userId,
            'created_at' => now(),
        ]);

        $this->releaseOrderReservations($order);
    }

    public function releaseOrderReservations(Order $order): void
    {
        foreach ($order->stockReservations()->where('status', 'active')->get() as $reservation) {
            $this->inventory->releaseReservation($reservation);
        }
    }

    /**
     * Hide an order from the customer's «سفارش‌های من» without deleting admin records.
     * Unpaid/draft orders also release stock and are marked cancelled for inventory clarity.
     */
    public function hideOrderFromCustomer(Order $order, User $user): void
    {
        if ($order->user_id !== $user->id) {
            throw ValidationException::withMessages([
                'order' => 'دسترسی به این سفارش مجاز نیست.',
            ]);
        }

        if ($order->isHiddenFromCustomer()) {
            return;
        }

        DB::transaction(function () use ($order, $user): void {
            $order = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($order->user_id !== $user->id) {
                throw ValidationException::withMessages([
                    'order' => 'دسترسی به این سفارش مجاز نیست.',
                ]);
            }

            if ($order->customer_hidden_at !== null) {
                return;
            }

            $fromStatus = $order->status;
            $wasUnpaid = $order->isDraft()
                || $order->isAwaitingPayment()
                || $order->isAwaitingPaymentReview();

            if ($wasUnpaid) {
                $this->releaseOrderReservations($order);

                if ($order->status !== OrderStatus::Cancelled) {
                    $order->forceFill([
                        'status' => OrderStatus::Cancelled,
                        'cancelled_at' => $order->cancelled_at ?? now(),
                    ]);
                }
            }

            $order->forceFill([
                'customer_hidden_at' => now(),
            ])->save();

            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'from_status' => $fromStatus?->value,
                'to_status' => $order->status->value,
                'note' => $wasUnpaid
                    ? 'حذف از سفارش‌های من توسط مشتری (سفارش در پنل مدیریت باقی ماند)'
                    : 'مخفی‌سازی از سفارش‌های من توسط مشتری',
                'user_id' => $user->id,
                'created_at' => now(),
            ]);
        });
    }

    /** @deprecated Use hideOrderFromCustomer — kept for call-site compatibility. */
    public function deleteUnpaidOrder(Order $order, User $user): void
    {
        $this->hideOrderFromCustomer($order, $user);
    }

    /**
     * Permanently delete an order from admin, restoring reserved or sold stock.
     */
    public function deleteOrder(Order $order, ?int $userId = null): void
    {
        DB::transaction(function () use ($order, $userId) {
            $order = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $reservations = $order->stockReservations()->lockForUpdate()->get();

            foreach ($reservations as $reservation) {
                if ($reservation->status === 'active') {
                    $this->inventory->releaseReservation($reservation);
                } elseif ($reservation->status === 'consumed') {
                    $this->inventory->stockIn(
                        (int) $reservation->warehouse_id,
                        (int) $reservation->product_id,
                        (int) $reservation->quantity,
                        $reservation->product_variant_id ? (int) $reservation->product_variant_id : null,
                        'برگشت موجودی پس از حذف سفارش '.$order->order_number,
                        $userId,
                        Order::class,
                        (int) $order->id,
                    );
                }
            }

            $order->stockReservations()->delete();
            CouponUsage::query()->where('order_id', $order->id)->delete();
            $order->delete();
        });
    }

    private function replaceDraftItemsFromCart(Order $order, Cart $cart): void
    {
        $order->items()->delete();

        foreach ($cart->items as $cartItem) {
            $this->createOrderItemFromCartItem($order, $cartItem);
        }
    }

    private function createOrderItemFromCartItem(Order $order, $cartItem): void
    {
        $product = $cartItem->product;
        $variant = $cartItem->productVariant;

        OrderItem::query()->create([
            'order_id' => $order->id,
            'product_id' => $cartItem->product_id,
            'product_variant_id' => $cartItem->product_variant_id,
            'product_name' => $product?->name ?? 'محصول',
            'product_sku' => $variant?->sku ?? $product?->sku ?? '',
            'variant_name' => $variant?->name,
            'quantity' => (int) $cartItem->quantity,
            'unit_price' => (int) $cartItem->unit_price,
            'discount_amount' => 0,
            'total_price' => $cartItem->lineTotal(),
            'product_snapshot' => [
                'product_id' => $product?->id,
                'name' => $product?->name,
                'sku' => $product?->sku,
                'variant' => $variant?->name,
            ],
        ]);
    }

    /**
     * @param  array<string, mixed>  $partial
     */
    private function syncDraftAddress(Order $order, User $user, array $partial): void
    {
        $hasAddressInput = ! empty($partial['customer_address_id'])
            || (! empty($partial['recipient_name']) && ! empty($partial['recipient_mobile']) && ! empty($partial['address']));

        if (! $hasAddressInput) {
            return;
        }

        try {
            $addressData = $this->resolveAddress($user, $partial);
        } catch (ValidationException) {
            return;
        }

        $existing = $order->address()->first();
        if ($existing) {
            $existing->forceFill($addressData)->save();
        } else {
            OrderAddress::query()->create([
                'order_id' => $order->id,
                ...$addressData,
            ]);
        }
    }

    private function generateOrderNumber(): string
    {
        do {
            $number = 'AALE-'.now()->format('Ymd').'-'.strtoupper(Str::random(4));
        } while (Order::query()->where('order_number', $number)->exists());

        return $number;
    }

    /**
     * @return array{recipient_name: string, recipient_mobile: string, province: string, city: string, postal_code: string, address: string}
     */
    private function resolveAddress(User $user, array $input): array
    {
        if (! empty($input['customer_address_id'])) {
            $address = CustomerAddress::query()
                ->where('user_id', $user->id)
                ->whereKey($input['customer_address_id'])
                ->first();

            if (! $address) {
                throw ValidationException::withMessages([
                    'customer_address_id' => 'آدرس انتخاب‌شده معتبر نیست.',
                ]);
            }

            return [
                'recipient_name' => $address->recipient_name,
                'recipient_mobile' => $address->recipient_mobile,
                'province' => $address->province,
                'city' => $address->city,
                'postal_code' => $address->postal_code,
                'address' => $address->address,
            ];
        }

        $required = ['recipient_name', 'recipient_mobile', 'province', 'city', 'postal_code', 'address'];
        $errors = [];

        foreach ($required as $field) {
            if (empty($input[$field])) {
                $errors[$field] = 'این فیلد الزامی است.';
            }
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        if (! preg_match('/^09\d{9}$/', (string) $input['recipient_mobile'])) {
            throw ValidationException::withMessages([
                'recipient_mobile' => 'فرمت شماره موبایل صحیح نیست.',
            ]);
        }

        if (! preg_match('/^\d{10}$/', (string) $input['postal_code'])) {
            throw ValidationException::withMessages([
                'postal_code' => 'کد پستی باید ۱۰ رقم باشد.',
            ]);
        }

        return [
            'recipient_name' => (string) $input['recipient_name'],
            'recipient_mobile' => (string) $input['recipient_mobile'],
            'province' => (string) $input['province'],
            'city' => (string) $input['city'],
            'postal_code' => (string) $input['postal_code'],
            'address' => (string) $input['address'],
        ];
    }
}