<?php

namespace App\Modules\Orders\Livewire;

use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Services\OrderService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Throwable;

#[Layout('layouts.storefront')]
class OrderShowPage extends Component
{
    public Order $order;

    public function mount(Order $order): void
    {
        if ($order->user_id !== Auth::id()) {
            abort(403);
        }

        if ($order->isHiddenFromCustomer()) {
            abort(404);
        }

        $this->order = $order->load(['items', 'address', 'statusHistories', 'payments']);
    }

    public function hideOrder(OrderService $orders)
    {
        $this->order->refresh();

        if ($this->order->user_id !== Auth::id()) {
            abort(403);
        }

        try {
            $orders->hideOrderFromCustomer($this->order, Auth::user());
            $this->dispatch('toast', message: 'سفارش از لیست شما حذف شد.', type: 'success');

            return $this->redirect(route('account.orders.index'), navigate: true);
        } catch (ValidationException $e) {
            $this->dispatch('toast', message: collect($e->errors())->flatten()->first() ?: 'حذف از لیست ممکن نیست.', type: 'error');
        } catch (Throwable $e) {
            $this->dispatch('toast', message: $e->getMessage() ?: 'حذف از لیست ممکن نیست.', type: 'error');
        }

        return null;
    }

    /** @deprecated compatibility */
    public function deleteUnpaid(OrderService $orders)
    {
        return $this->hideOrder($orders);
    }

    public function render()
    {
        return view('livewire.orders.order-show-page', [
            'statusLabel' => $this->order->status->label(),
            'currencyLabel' => config('aale.currency_label', 'ریال'),
        ])->title('سفارش '.$this->order->order_number.' | آله مارکت');
    }
}
