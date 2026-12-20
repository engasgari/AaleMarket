<?php

namespace App\Modules\Admin\Livewire\Orders;

use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Services\OrderService;
use App\Support\Livewire\DispatchesToasts;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class OrderShow extends Component
{
    use DispatchesToasts;

    public Order $order;

    public string $newStatus = '';

    public ?string $statusNote = null;

    public string $shippingTrackingCode = '';

    public string $shippingCourierPhone = '';

    public int $addQuantity = 1;

    public function mount(Order $order): void
    {
        $this->authorize('orders.view');
        $this->refreshOrder($order);
    }

    public function selectStatus(string $status): void
    {
        $this->authorize('orders.update');

        try {
            OrderStatus::from($status);
        } catch (\ValueError) {
            return;
        }

        $this->newStatus = $status;
    }

    public function updateStatus(OrderService $orders): void
    {
        $this->authorize('orders.update');

        $this->validate([
            'newStatus' => ['required', 'string'],
            'statusNote' => ['nullable', 'string', 'max:500'],
        ]);

        $toStatus = OrderStatus::from($this->newStatus);

        if ($this->order->status === $toStatus) {
            $this->toastSuccess('وضعیت تغییری نکرده است.');

            return;
        }

        if ($toStatus === OrderStatus::Shipped) {
            $this->order->loadMissing('shippingMethod');

            if ($this->order->usesPostalShipping()) {
                $this->validate([
                    'shippingTrackingCode' => ['required', 'string', 'min:4', 'max:120'],
                ], [
                    'shippingTrackingCode.required' => 'کد پیگیری پست را وارد کنید.',
                    'shippingTrackingCode.min' => 'کد پیگیری باید حداقل ۴ کاراکتر باشد.',
                ]);
            } elseif ($this->order->usesCourierShipping()) {
                $this->validate([
                    'shippingCourierPhone' => ['required', 'regex:/^09\d{9}$/'],
                ], [
                    'shippingCourierPhone.required' => 'شماره موبایل پیک را وارد کنید.',
                    'shippingCourierPhone.regex' => 'شماره پیک باید به‌صورت 09xxxxxxxxx باشد.',
                ]);
            }
        }

        try {
            $orders->changeStatus(
                $this->order,
                $toStatus,
                auth()->id(),
                $this->statusNote ?: 'تغییر وضعیت توسط مدیر',
                [
                    'shipping_tracking_code' => $this->shippingTrackingCode,
                    'shipping_courier_phone' => $this->shippingCourierPhone,
                ],
            );
        } catch (ValidationException $e) {
            $this->toastValidation($e);
            throw $e;
        }

        $this->statusNote = null;
        $this->refreshOrder($this->order);
        $this->toastSuccess('وضعیت سفارش ذخیره شد.');
        session()->flash('status', 'وضعیت سفارش ذخیره شد.');
    }

    public function confirmPayment(OrderService $orders): void
    {
        $this->authorize('orders.update');

        try {
            $orders->confirmManualPayment($this->order, auth()->id(), $this->statusNote ?: null);
        } catch (ValidationException $e) {
            $this->toastValidation($e);

            return;
        }

        $this->refreshOrder($this->order);
        $this->toastSuccess('پرداخت سفارش تأیید شد.');
        session()->flash('status', 'پرداخت سفارش تأیید شد.');
    }

    public function increaseItemQty(int $itemId, OrderService $orders): void
    {
        $this->authorize('orders.update');
        $item = $this->order->items->firstWhere('id', $itemId);
        if (! $item) {
            return;
        }

        $this->mutateItemQty($orders, $itemId, (int) $item->quantity + 1);
    }

    public function decreaseItemQty(int $itemId, OrderService $orders): void
    {
        $this->authorize('orders.update');
        $item = $this->order->items->firstWhere('id', $itemId);
        if (! $item) {
            return;
        }

        $this->mutateItemQty($orders, $itemId, (int) $item->quantity - 1);
    }

    public function removeItem(int $itemId, OrderService $orders): void
    {
        $this->authorize('orders.update');

        try {
            $orders->removeOrderItem($this->order, $itemId, auth()->id());
        } catch (ValidationException $e) {
            $this->toastValidation($e);

            return;
        }

        $this->refreshOrder($this->order);
        $this->toastSuccess('آیتم حذف شد.');
        $this->dispatch('order-items-changed');
    }

    public function deleteOrder(OrderService $orders): void
    {
        $this->authorize('orders.delete');

        try {
            $orders->deleteOrder($this->order, auth()->id());
        } catch (\Throwable $e) {
            $this->toastError($e->getMessage() ?: 'حذف سفارش ممکن نیست.');

            return;
        }

        session()->flash('status', 'سفارش حذف شد.');
        $this->redirect(route('admin.orders.index'), navigate: true);
    }

    public function addProduct(int $productId, OrderService $orders): void
    {
        $this->authorize('orders.update');

        $qty = max(1, (int) $this->addQuantity);

        try {
            $orders->addProductToOrder($this->order, $productId, $qty, auth()->id());
        } catch (ValidationException $e) {
            $this->toastValidation($e);

            return;
        }

        $this->addQuantity = 1;
        $this->refreshOrder($this->order);
        $this->toastSuccess('محصول به سفارش اضافه شد.');
        $this->dispatch('order-items-changed');
    }

    public function render(): View
    {
        return view('livewire.admin.orders.order-show', [
            'statuses' => $this->statusStripCases(),
            'orderProductIds' => $this->order->items
                ->pluck('product_id')
                ->filter()
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all(),
            'showTrackingField' => $this->newStatus === OrderStatus::Shipped->value && $this->order->usesPostalShipping(),
            'showCourierPhoneField' => $this->newStatus === OrderStatus::Shipped->value && $this->order->usesCourierShipping(),
            'statusReachedIndex' => $this->statusReachedIndex(),
            'productSuggestUrl' => route('admin.orders.product-suggest'),
        ])->title('سفارش '.$this->order->order_number);
    }

    /**
     * @return list<OrderStatus>
     */
    private function statusStripCases(): array
    {
        return [
            OrderStatus::Draft,
            OrderStatus::PendingPayment,
            OrderStatus::PaymentReview,
            OrderStatus::Paid,
            OrderStatus::Processing,
            OrderStatus::PreparingShipment,
            OrderStatus::Shipped,
            OrderStatus::Delivered,
            OrderStatus::Cancelled,
            OrderStatus::Refunded,
        ];
    }

    private function statusReachedIndex(): int
    {
        $current = $this->order->status;
        foreach ($this->statusStripCases() as $i => $status) {
            if ($status === $current) {
                return $i;
            }
        }

        return -1;
    }

    private function mutateItemQty(OrderService $orders, int $itemId, int $quantity): void
    {
        try {
            $orders->updateOrderItemQuantity($this->order, $itemId, $quantity, auth()->id());
        } catch (ValidationException $e) {
            $this->toastValidation($e);

            return;
        }

        $this->refreshOrder($this->order);
        $this->toastSuccess('آیتم‌های سفارش به‌روز شد.');
        $this->dispatch('order-items-changed');
    }

    private function refreshOrder(Order $order): void
    {
        $this->order = $order->fresh([
            'user',
            'address',
            'items',
            'payments',
            'paymentMethod',
            'shippingMethod',
            'statusHistories.user',
        ]) ?? $order->load([
            'user',
            'address',
            'items',
            'payments',
            'paymentMethod',
            'shippingMethod',
            'statusHistories.user',
        ]);

        $this->newStatus = $this->order->status->value;
        $this->shippingTrackingCode = (string) ($this->order->shipping_tracking_code ?: '');
        $this->shippingCourierPhone = (string) ($this->order->shipping_courier_phone ?: '');
    }
}
