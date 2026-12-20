<?php

namespace App\Modules\Checkout\Livewire;

use App\Modules\Cart\Services\CartService;
use App\Modules\Customers\Models\CustomerAddress;
use App\Modules\Customers\Services\CustomerAddressService;
use App\Modules\Discounts\Services\CouponService;
use App\Modules\Notifications\Services\SmsService;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Services\OrderService;
use App\Modules\Payments\Services\PaymentMethodService;
use App\Modules\Shipping\Services\ShippingService;
use App\Support\Livewire\DispatchesToasts;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Throwable;

#[Layout('layouts.storefront')]
#[Title('تسویه حساب | آله مارکت')]
class CheckoutPage extends Component
{
    use DispatchesToasts;

    #[Url(as: 'resume', history: true, except: null)]
    public ?int $resume = null;

    public int $step = 1;

    public ?int $customerAddressId = null;

    public string $recipientName = '';

    public string $recipientMobile = '';

    public string $province = '';

    public string $city = '';

    public string $postalCode = '';

    public string $address = '';

    public bool $useNewAddress = false;

    public bool $saveNewAddress = true;

    public ?int $shippingMethodId = null;

    public ?int $paymentMethodId = null;

    public string $paymentReference = '';

    public string $paymentNote = '';

    public bool $cashAcknowledged = false;

    public string $couponCode = '';

    public ?int $appliedDiscount = null;

    public string $notes = '';

    public string $clientToken;

    public function mount(
        CartService $cartService,
        PaymentMethodService $paymentMethods,
        OrderService $orders,
    ): void {
        $user = Auth::user();
        $cart = $cartService->getOrCreateForUser($user);

        if ($cartService->isEmpty($cart)) {
            // Allow resuming a draft that still has lines even if cart was cleared unexpectedly.
            $orphanDraft = $this->resume
                ? Order::query()->where('user_id', $user->id)->whereKey($this->resume)->first()
                : $orders->findUserDraft($user);

            if (! $orphanDraft || ! $orphanDraft->isResumableCheckout() || $orphanDraft->items()->count() === 0) {
                session()->flash('error', 'سبد خرید شما خالی است.');
                $this->redirect(route('cart.index'), navigate: true);

                return;
            }

            try {
                $orders->restoreCartFromDraft($orphanDraft, $user);
                $cart = $cartService->getOrCreateForUser($user);
            } catch (Throwable) {
                session()->flash('error', 'امکان ادامه این پیش‌نویس وجود ندارد.');
                $this->redirect(route('account.orders.index'), navigate: true);

                return;
            }

            if ($cartService->isEmpty($cart)) {
                session()->flash('error', 'اقلام این پیش‌نویس دیگر موجود نیستند.');
                $this->redirect(route('account.orders.index'), navigate: true);

                return;
            }
        }

        $this->clientToken = (string) Str::uuid();

        $defaultAddress = CustomerAddress::query()
            ->where('user_id', $user->id)
            ->orderByDesc('is_default')
            ->first();

        if ($defaultAddress) {
            $this->customerAddressId = $defaultAddress->id;
        }

        $firstPayment = $paymentMethods->listActiveMethods()->first();
        if ($firstPayment) {
            $this->paymentMethodId = $firstPayment->id;
        }

        // Persist/refresh the open draft so it appears under «سفارش‌های من».
        $draft = $orders->syncDraftFromCart($user, [
            'customer_address_id' => $this->customerAddressId,
            'shipping_method_id' => $this->shippingMethodId,
            'payment_method_id' => $this->paymentMethodId,
            'coupon_code' => $this->couponCode !== '' ? $this->couponCode : null,
            'notes' => $this->notes !== '' ? $this->notes : null,
        ]);

        if ($this->resume) {
            $resumeOrder = Order::query()
                ->where('user_id', $user->id)
                ->whereKey($this->resume)
                ->first();

            if ($resumeOrder && $resumeOrder->isResumableCheckout()) {
                $priceCheck = $orders->refreshDraftPrices($resumeOrder);
                $draft = $priceCheck['order'];

                if ($priceCheck['changed']) {
                    $this->toastSuccess(
                        'قیمت‌ها به‌روز شد. مبلغ قبلی: '
                        .number_format($priceCheck['old_total'])
                        .' — مبلغ جدید: '
                        .number_format($priceCheck['new_total'])
                        .' '
                        .config('aale.currency_label', 'ریال')
                    );
                }
            }
        } elseif ($draft) {
            $priceCheck = $orders->refreshDraftPrices($draft);
            $draft = $priceCheck['order'];
        }

        if ($draft) {
            // Prefill known draft fields, but always start from step 1 so the user walks the wizard.
            $this->hydrateFromDraft($draft);
            $this->step = 1;
        }
    }

    private function hydrateFromDraft(Order $draft): void
    {
        $draft->loadMissing(['address']);

        if ($draft->shipping_method_id) {
            $this->shippingMethodId = (int) $draft->shipping_method_id;
        }

        if ($draft->payment_method_id) {
            $this->paymentMethodId = (int) $draft->payment_method_id;
        }

        if ($draft->coupon_code) {
            $this->couponCode = (string) $draft->coupon_code;
            $this->appliedDiscount = (int) $draft->discount_amount;
        }

        if ($draft->notes) {
            $this->notes = (string) $draft->notes;
        }

        if ($draft->address) {
            $this->useNewAddress = false;
            $matched = CustomerAddress::query()
                ->where('user_id', Auth::id())
                ->where('recipient_mobile', $draft->address->recipient_mobile)
                ->where('postal_code', $draft->address->postal_code)
                ->where('address', $draft->address->address)
                ->first();

            if ($matched) {
                $this->customerAddressId = $matched->id;
            } else {
                $this->useNewAddress = true;
                $this->saveNewAddress = false;
                $this->recipientName = (string) $draft->address->recipient_name;
                $this->recipientMobile = (string) $draft->address->recipient_mobile;
                $this->province = (string) $draft->address->province;
                $this->city = (string) $draft->address->city;
                $this->postalCode = (string) $draft->address->postal_code;
                $this->address = (string) $draft->address->address;
            }
        }
    }

    public function goToStep(int $step): void
    {
        if ($step < 1 || $step > 4) {
            return;
        }

        try {
            if ($step > $this->step) {
                $this->validateCurrentStep();
            }
        } catch (ValidationException $e) {
            $this->toastValidation($e);
            throw $e;
        }

        $this->step = $step;
    }

    public function nextStep(): void
    {
        try {
            $this->validateCurrentStep();
        } catch (ValidationException $e) {
            $this->toastValidation($e);
            throw $e;
        }

        $this->step = min(4, $this->step + 1);
    }

    public function previousStep(): void
    {
        $this->step = max(1, $this->step - 1);
    }

    public function applyCoupon(CartService $cartService, CouponService $coupons): void
    {
        try {
            $this->validate([
                'couponCode' => ['required', 'string', 'max:50'],
            ], [
                'couponCode.required' => 'کد تخفیف را وارد کنید.',
            ]);

            $cart = $cartService->getOrCreateForUser(Auth::user());
            $cart->load('items.product.categories');
            $cartService->refreshLinePrices($cart);
            $cart->refresh()->load('items');

            $subtotal = $cartService->subtotal($cart);

            $result = $coupons->validateAndCalculate(
                trim($this->couponCode),
                Auth::user(),
                $subtotal,
                $cart->items,
            );

            $this->appliedDiscount = $result['discount_amount'];
            $this->toastSuccess('کد تخفیف اعمال شد.');
        } catch (ValidationException $e) {
            $this->toastValidation($e);
            throw $e;
        } catch (Throwable $e) {
            $this->toastThrowable($e, 'اعمال کد تخفیف ممکن نیست.');
        }
    }

    public function removeCoupon(): void
    {
        $this->couponCode = '';
        $this->appliedDiscount = null;
        $this->toastSuccess('کد تخفیف حذف شد.');
    }

    public function placeOrder(
        OrderService $orders,
        CustomerAddressService $addressBook,
        SmsService $sms,
    ) {
        $this->step = 4;

        try {
            $this->validateCurrentStep();

            $coupon = $this->couponCode !== '' ? trim($this->couponCode) : null;
            $customerAddressId = $this->useNewAddress ? null : $this->customerAddressId;

            if ($this->useNewAddress && $this->saveNewAddress) {
                $saved = $addressBook->create(Auth::user(), [
                    'title' => 'آدرس سفارش',
                    'recipient_name' => $this->recipientName,
                    'recipient_mobile' => $this->recipientMobile,
                    'province' => $this->province,
                    'city' => $this->city,
                    'postal_code' => $this->postalCode,
                    'address' => $this->address,
                    'is_default' => ! Auth::user()->addresses()->exists(),
                ]);
                $customerAddressId = $saved->id;
                $this->customerAddressId = $saved->id;
                $this->useNewAddress = false;
            }

            $order = $orders->createFromCart(Auth::user(), [
                'customer_address_id' => $customerAddressId,
                'recipient_name' => $this->recipientName,
                'recipient_mobile' => $this->recipientMobile,
                'province' => $this->province,
                'city' => $this->city,
                'postal_code' => $this->postalCode,
                'address' => $this->address,
                'shipping_method_id' => (int) $this->shippingMethodId,
                'defer_payment' => true,
                'coupon_code' => $coupon,
                'notes' => $this->notes ?: null,
                'client_token' => $this->clientToken,
            ]);

            try {
                $sms->sendOrderAwaitingPayment($order);
            } catch (Throwable $smsError) {
                // Order must succeed even if SMS fails.
                Log::warning('Order awaiting-payment SMS failed', [
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'error' => $smsError->getMessage(),
                ]);
            }

            $this->toastSuccess('سفارش ثبت شد. برای پرداخت اقدام کنید.');
            session()->flash('status', 'سفارش ثبت شد. برای پرداخت اقدام کنید.');

            return $this->redirect(route('account.orders.show', $order), navigate: true);
        } catch (ValidationException $e) {
            $this->toastValidation($e);
            throw $e;
        } catch (Throwable $e) {
            $this->toastThrowable($e, 'ثبت سفارش ممکن نیست. لطفاً دوباره تلاش کنید.');

            return null;
        }
    }

    public function render(CartService $cartService, ShippingService $shipping)
    {
        $cart = $cartService->getOrCreateForUser(Auth::user());
        $cart->load(['items.product', 'items.productVariant']);
        $cartService->refreshLinePrices($cart);
        $cart->refresh()->load(['items.product', 'items.productVariant']);

        $subtotal = $cartService->subtotal($cart);
        $discount = $this->appliedDiscount ?? 0;
        $afterDiscount = max(0, $subtotal - $discount);

        $shippingPrice = 0;
        $selectedMethod = null;

        if ($this->shippingMethodId) {
            try {
                $quote = $shipping->quote((int) $this->shippingMethodId, $afterDiscount);
                $shippingPrice = $quote['price'];
                $selectedMethod = $quote['method'];
            } catch (ValidationException) {
                // ignore on render
            }
        }

        $total = $afterDiscount + $shippingPrice;

        $addresses = CustomerAddress::query()
            ->where('user_id', Auth::id())
            ->orderByDesc('is_default')
            ->get();

        return view('livewire.checkout.checkout-page', [
            'cartItems' => $cart->items,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'shippingPrice' => $shippingPrice,
            'total' => $total,
            'shippingMethods' => $shipping->listActiveMethods(),
            'selectedMethod' => $selectedMethod,
            'addresses' => $addresses,
            'currencyLabel' => config('aale.currency_label', 'ریال'),
        ]);
    }

    private function validateCurrentStep(): void
    {
        if (in_array($this->step, [1, 4], true)) {
            $this->validateAddressStep();
        }

        if (in_array($this->step, [2, 4], true)) {
            $this->validate([
                'shippingMethodId' => ['required', 'integer'],
            ], [
                'shippingMethodId.required' => 'روش ارسال را انتخاب کنید.',
            ]);
        }
    }

    private function validateAddressStep(): void
    {
        if (! $this->useNewAddress && $this->customerAddressId) {
            return;
        }

        if (! $this->useNewAddress && ! $this->customerAddressId) {
            throw ValidationException::withMessages([
                'customerAddressId' => 'یک آدرس انتخاب کنید یا آدرس جدید وارد کنید.',
            ]);
        }

        $this->useNewAddress = true;

        $this->validate([
            'recipientName' => ['required', 'string', 'max:100'],
            'recipientMobile' => ['required', 'regex:/^09\d{9}$/'],
            'province' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'postalCode' => ['required', 'regex:/^\d{10}$/'],
            'address' => ['required', 'string', 'max:1000'],
        ], [
            'recipientName.required' => 'نام گیرنده الزامی است.',
            'recipientMobile.required' => 'شماره موبایل گیرنده الزامی است.',
            'recipientMobile.regex' => 'فرمت شماره موبایل صحیح نیست.',
            'province.required' => 'استان الزامی است.',
            'city.required' => 'شهر الزامی است.',
            'postalCode.required' => 'کد پستی الزامی است.',
            'postalCode.regex' => 'کد پستی باید ۱۰ رقم باشد.',
            'address.required' => 'آدرس کامل الزامی است.',
        ]);
    }
}
