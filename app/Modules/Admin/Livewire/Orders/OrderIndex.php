<?php

namespace App\Modules\Admin\Livewire\Orders;

use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Services\OrderService;
use App\Support\Livewire\DispatchesToasts;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

#[Layout('layouts.admin')]
#[Title('سفارش‌ها')]
class OrderIndex extends Component
{
    use DispatchesToasts;
    use WithPagination;

    public function deleteOrder(int $orderId, OrderService $orders): void
    {
        $this->authorize('orders.delete');

        $order = Order::query()->whereKey($orderId)->firstOrFail();

        try {
            $orders->deleteOrder($order, auth()->id());
        } catch (Throwable $e) {
            $this->toastError($e->getMessage() ?: 'حذف سفارش ممکن نیست.');

            return;
        }

        $this->toastSuccess('سفارش حذف شد.');
        session()->flash('status', 'سفارش حذف شد.');
    }

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = '';

    public function mount(): void
    {
        $this->authorize('orders.view');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public static function statusLabel(OrderStatus $status): string
    {
        return $status->label();
    }

    public function render(): View
    {
        $orders = Order::query()
            ->with(['user', 'address'])
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->when($this->search !== '', function ($q) {
                $term = $this->search;
                $q->where(function ($q) use ($term) {
                    $q->where('order_number', 'like', '%'.$term.'%')
                        ->orWhereHas('address', fn ($a) => $a->where('recipient_mobile', 'like', '%'.$term.'%'))
                        ->orWhereHas('user', fn ($u) => $u->where('mobile', 'like', '%'.$term.'%'));
                });
            })
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('livewire.admin.orders.order-index', [
            'orders' => $orders,
            'statuses' => OrderStatus::cases(),
        ]);
    }
}