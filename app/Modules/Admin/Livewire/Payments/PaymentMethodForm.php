<?php

namespace App\Modules\Admin\Livewire\Payments;

use App\Modules\Payments\Enums\PaymentMethodType;
use App\Modules\Payments\Models\PaymentMethod;
use App\Support\Livewire\DispatchesToasts;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class PaymentMethodForm extends Component
{
    use DispatchesToasts;

    public ?PaymentMethod $paymentMethod = null;

    public string $name = '';

    public string $code = '';

    public string $type = 'online';

    public ?string $description = null;

    public bool $is_active = true;

    public int $sort_order = 0;

    public ?string $bank_name = null;

    public ?string $account_holder = null;

    public ?string $card_number = null;

    public ?string $account_number = null;

    public ?string $sheba = null;

    public ?string $finance_phone = null;

    public ?string $instructions = null;

    public function mount(?PaymentMethod $paymentMethod = null): void
    {
        $this->paymentMethod = $paymentMethod?->exists ? $paymentMethod : null;

        if ($this->paymentMethod) {
            $this->authorize('payments.update');
            $this->name = (string) $this->paymentMethod->name;
            $this->code = (string) $this->paymentMethod->code;
            $this->type = $this->paymentMethod->type->value;
            $this->description = $this->paymentMethod->description;
            $this->is_active = (bool) $this->paymentMethod->is_active;
            $this->sort_order = (int) $this->paymentMethod->sort_order;
            $this->bank_name = $this->paymentMethod->bank_name;
            $this->account_holder = $this->paymentMethod->account_holder;
            $this->card_number = $this->paymentMethod->card_number;
            $this->account_number = $this->paymentMethod->account_number;
            $this->sheba = $this->paymentMethod->sheba;
            $this->finance_phone = $this->paymentMethod->finance_phone;
            $this->instructions = $this->paymentMethod->instructions;
        } else {
            $this->authorize('payments.create');
        }
    }

    public function save(): void
    {
        $this->paymentMethod ? $this->authorize('payments.update') : $this->authorize('payments.create');

        $methodId = $this->paymentMethod?->id;

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:64',
                Rule::unique('payment_methods', 'code')->ignore($methodId),
            ],
            'type' => ['required', Rule::enum(PaymentMethodType::class)],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['boolean'],
            'sort_order' => ['integer', 'min:0'],
            'bank_name' => ['nullable', 'string', 'max:120'],
            'account_holder' => ['nullable', 'string', 'max:160'],
            'card_number' => ['nullable', 'string', 'max:40'],
            'account_number' => ['nullable', 'string', 'max:40'],
            'sheba' => ['nullable', 'string', 'max:40'],
            'finance_phone' => ['nullable', 'string', 'max:40'],
            'instructions' => ['nullable', 'string', 'max:5000'],
        ];

        if ($this->type === PaymentMethodType::CardTransfer->value) {
            $rules['bank_name'] = ['required', 'string', 'max:120'];
            $rules['account_holder'] = ['required', 'string', 'max:160'];
            $rules['card_number'] = ['required', 'string', 'max:40'];
            $rules['instructions'] = ['required', 'string', 'max:5000'];
        }

        if ($this->type === PaymentMethodType::Cash->value) {
            $rules['instructions'] = ['required', 'string', 'max:5000'];
        }

        try {
            $data = $this->validate($rules);
        } catch (ValidationException $e) {
            $this->toastValidation($e);
            throw $e;
        }

        $payload = [
            'name' => $data['name'],
            'code' => $data['code'],
            'type' => $data['type'],
            'description' => $data['description'] ?? null,
            'is_active' => (bool) $this->is_active,
            'sort_order' => (int) $this->sort_order,
            'bank_name' => $data['bank_name'] ?? null,
            'account_holder' => $data['account_holder'] ?? null,
            'card_number' => $data['card_number'] ?? null,
            'account_number' => $data['account_number'] ?? null,
            'sheba' => $data['sheba'] ?? null,
            'finance_phone' => $data['finance_phone'] ?? null,
            'instructions' => $data['instructions'] ?? null,
        ];

        if ($this->paymentMethod) {
            $this->paymentMethod->update($payload);
        } else {
            $this->paymentMethod = PaymentMethod::query()->create($payload);
        }

        $this->toastSuccess('روش پرداخت ذخیره شد.');
        session()->flash('status', 'روش پرداخت ذخیره شد.');
        $this->redirect(route('admin.payment-methods.edit', $this->paymentMethod), navigate: true);
    }

    public function render(): View
    {
        return view('livewire.admin.payments.payment-method-form', [
            'typeOptions' => PaymentMethodType::options(),
        ])->title($this->paymentMethod ? 'ویرایش روش پرداخت' : 'روش پرداخت جدید');
    }
}
