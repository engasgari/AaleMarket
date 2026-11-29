<?php

namespace App\Modules\Admin\Livewire\Payments;

use App\Modules\Payments\Models\PaymentMethod;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
#[Title('روش‌های پرداخت')]
class PaymentMethodIndex extends Component
{
    use WithPagination;

    public function mount(): void
    {
        $this->authorize('payments.view');
    }

    public function render(): View
    {
        $methods = PaymentMethod::query()
            ->ordered()
            ->paginate(20);

        return view('livewire.admin.payments.payment-method-index', [
            'methods' => $methods,
        ]);
    }
}
