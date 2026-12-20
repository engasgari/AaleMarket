<?php

namespace App\Modules\Orders\Livewire;

use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Services\OrderService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

#[Layout('layouts.storefront')]
#[Title('سفارش‌های من | آله مارکت')]
class OrderListPage extends Component
{
    use WithPagination;

    public function hideOrder(int $orderId, OrderService $orders): void
    {
        $order = Order::query()
            ->where('user_id', Auth::id())
            ->whereNull('customer_hidden_at')
            ->whereKey($orderId)
            ->firstOrFail();

        try {
            $orders->hideOrderFromCustomer($order, Auth::user());
            $this->dispatch('toast', message: 'سفارش از لیست شما حذف شد.', type: 'success');
        } catch (ValidationException $e) {
            $this->dispatch('toast', message: collect($e->errors())->flatten()->first() ?: 'حذف از لیست ممکن نیست.', type: 'error');
        } catch (Throwable $e) {
            $this->dispatch('toast', message: $e->getMessage() ?: 'حذف از لیست ممکن نیست.', type: 'error');
        }
    }

    /** @deprecated compatibility for older wire:click names */
    public function deleteUnpaid(int $orderId, OrderService $orders): void
    {
        $this->hideOrder($orderId, $orders);
    }

    public function render(OrderService $orders)
    {
        // Keep an open cart visible as a draft under «سفارش‌های من».
        try {
            $orders->syncDraftFromCart(Auth::user());
        } catch (Throwable) {
            // Listing must never break if draft sync fails.
        }

        $orderList = Order::query()
            ->where('user_id', Auth::id())
            ->visibleToCustomer()
            ->with(['items'])
            ->orderByDesc('created_at')
            ->paginate(15);

        return view('livewire.orders.order-list-page', [
            'orders' => $orderList,
            'currencyLabel' => config('aale.currency_label', 'ریال'),
        ]);
    }
}
