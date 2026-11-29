<?php

namespace App\Modules\Payments\Services;

use App\Modules\Payments\Models\PaymentMethod;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class PaymentMethodService
{
    /** @return Collection<int, PaymentMethod> */
    public function listActiveMethods(): Collection
    {
        return PaymentMethod::query()
            ->active()
            ->ordered()
            ->get();
    }

    public function findActive(int $id): PaymentMethod
    {
        $method = PaymentMethod::query()
            ->active()
            ->whereKey($id)
            ->first();

        if (! $method) {
            throw ValidationException::withMessages([
                'payment_method_id' => 'روش پرداخت انتخاب‌شده معتبر نیست.',
            ]);
        }

        return $method;
    }
}
