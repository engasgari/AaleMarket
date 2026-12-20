<?php

namespace App\Modules\Orders\Livewire;

use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Services\OrderService;
use App\Modules\Payments\Models\PaymentMethod;
use App\Modules\Payments\Services\PaymentMethodService;
use App\Modules\Payments\Services\PaymentService;
use App\Support\Livewire\DispatchesToasts;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Throwable;

#[Layout('layouts.storefront')]
class OrderPayPage extends Component
{
    use DispatchesToasts;

    public Order $order;

    public ?int $paymentMethodId = null;

    public string $paymentReference = '';

    public string $paymentNote = '';

    public bool $cashAcknowledged = false;

    public function mount(Order $order, PaymentMethodService $paymentMethods): void
    {
        if ($order->user_id !== Auth::id()) {
            abort(403);
        }

        if ($order->isHiddenFromCustomer()) {
            abort(404);
        }

        if (! $order->isAwaitingPayment()) {
            session()->flash('error', 'این سفارش قابل پرداخت نیست.');
            $this->redirect(route('account.orders.show', $order), navigate: true);

            return;
        }

        $this->order = $order->load(['items', 'address']);

        if ($order->payment_method_id) {
            $this->paymentMethodId = (int) $order->payment_method_id;
        } else {
            $first = $paymentMethods->listActiveMethods()->first();
            if ($first) {
                $this->paymentMethodId = $first->id;
            }
        }
    }

    public function submit(
        OrderService $orders,
        PaymentService $payments,
        PaymentMethodService $paymentMethods,
    ) {
        $this->order->refresh();

        if ($this->order->user_id !== Auth::id()) {
            abort(403);
        }

        if (! $this->order->isAwaitingPayment()) {
            $this->toastError('این سفارش قابل پرداخت نیست.');

            return $this->redirect(route('account.orders.show', $this->order), navigate: true);
        }

        try {
            $this->validate([
                'paymentMethodId' => ['required', 'integer'],
            ], [
                'paymentMethodId.required' => 'روش پرداخت را انتخاب کنید.',
            ]);

            $selectedPayment = $paymentMethods->findActive((int) $this->paymentMethodId);
            $this->validatePaymentDetails($selectedPayment);

            $order = $orders->applyPaymentMethod($this->order, Auth::user(), [
                'payment_method_id' => (int) $this->paymentMethodId,
                'payment_reference' => $this->paymentReference,
                'payment_note' => $this->paymentNote ?: null,
                'cash_acknowledged' => $this->cashAcknowledged,
            ]);

            $this->order = $order;

            if ($selectedPayment->isOnline()) {
                $payment = $payments->createPaymentForOrder($order, Auth::user());
                $redirectUrl = $payments->redirectToGateway($payment);

                return redirect()->away($redirectUrl);
            }

            $this->toastSuccess('پرداخت ثبت شد و در انتظار تأیید واحد مالی است.');
            session()->flash('status', 'پرداخت ثبت شد و در انتظار تأیید واحد مالی است.');

            return $this->redirect(route('account.orders.show', $order), navigate: true);
        } catch (ValidationException $e) {
            $this->toastValidation($e);
            throw $e;
        } catch (Throwable $e) {
            $this->toastThrowable($e, 'ثبت پرداخت ممکن نیست. لطفاً دوباره تلاش کنید.');

            return null;
        }
    }

    public function render(PaymentMethodService $paymentMethods)
    {
        $paymentMethodList = $paymentMethods->listActiveMethods();
        $selectedPayment = $paymentMethodList->firstWhere('id', (int) $this->paymentMethodId);

        return view('livewire.orders.order-pay-page', [
            'paymentMethods' => $paymentMethodList,
            'selectedPayment' => $selectedPayment,
            'currencyLabel' => config('aale.currency_label', 'ریال'),
        ])->title('پرداخت سفارش '.$this->order->order_number.' | آله مارکت');
    }

    private function validatePaymentDetails(PaymentMethod $method): void
    {
        if ($method->isCardTransfer()) {
            $this->validate([
                'paymentReference' => ['required', 'string', 'min:4', 'max:120'],
            ], [
                'paymentReference.required' => 'کد پیگیری یا ۴ رقم آخر کارت مبدأ را وارد کنید.',
                'paymentReference.min' => 'کد پیگیری باید حداقل ۴ کاراکتر باشد.',
            ]);
        }

        if ($method->isCash()) {
            $this->validate([
                'cashAcknowledged' => ['accepted'],
            ], [
                'cashAcknowledged.accepted' => 'برای پرداخت نقدی باید شرایط را تأیید کنید.',
            ]);
        }
    }
}
