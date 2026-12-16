<?php

namespace App\Modules\Admin\Livewire\Customers;

use App\Models\User;
use App\Modules\Customers\Models\CustomerProfile;
use App\Support\Livewire\DispatchesToasts;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.admin')]
#[Title('مشتری')]
class CustomerForm extends Component
{
    use DispatchesToasts;

    public ?User $customer = null;

    public string $name = '';

    public string $mobile = '';

    public ?string $email = null;

    public string $password = '';

    public string $password_confirmation = '';

    public string $status = 'active';

    public ?string $notes = null;

    public function mount(?User $customer = null): void
    {
        $this->customer = $customer?->exists ? $customer : null;

        if ($this->customer) {
            $this->authorize('customers.update');

            abort_if($this->customer->isStaff(), 404);

            $this->customer->loadMissing('profile');
            $this->name = (string) $this->customer->name;
            $this->mobile = (string) ($this->customer->mobile ?? '');
            $this->email = $this->customer->email;
            $this->status = (string) ($this->customer->status ?? 'active');
            $this->notes = $this->customer->profile?->notes;
        } else {
            $this->authorize('customers.create');
        }
    }

    public function save(): void
    {
        $this->customer ? $this->authorize('customers.update') : $this->authorize('customers.create');

        if ($this->customer?->isStaff()) {
            $this->toastError('این حساب کاربر پنل است؛ از بخش کاربران ویرایش کنید.');
            $this->redirect(route('admin.users.edit', $this->customer), navigate: true);

            return;
        }

        $customerId = $this->customer?->id;

        $rules = [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'mobile' => [
                'required',
                'regex:/^09\d{9}$/',
                Rule::unique('users', 'mobile')->ignore($customerId),
            ],
            'email' => [
                'nullable',
                'email',
                'max:190',
                Rule::unique('users', 'email')->ignore($customerId),
            ],
            'status' => ['required', Rule::in(['active', 'inactive', 'banned'])],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];

        if (! $this->customer) {
            $rules['password'] = ['required', 'confirmed', Password::min(8)];
        } elseif ($this->password !== '') {
            $rules['password'] = ['confirmed', Password::min(8)];
        }

        try {
            $data = $this->validate($rules, [
                'mobile.regex' => 'فرمت شماره موبایل صحیح نیست.',
                'mobile.unique' => 'این شماره موبایل قبلاً ثبت شده است.',
                'email.unique' => 'این ایمیل قبلاً ثبت شده است.',
                'password.confirmed' => 'تأیید رمز عبور مطابقت ندارد.',
            ]);
        } catch (ValidationException $e) {
            $this->toastValidation($e);
            throw $e;
        }

        if ($this->customer) {
            $payload = [
                'name' => trim($data['name']),
                'mobile' => $data['mobile'],
                'email' => filled($data['email'] ?? null) ? trim($data['email']) : null,
                'status' => $data['status'],
            ];

            if ($this->password !== '') {
                $payload['password'] = Hash::make($this->password);
            }

            $this->customer->update($payload);
            $this->syncProfile($this->customer, $data['name'], $data['notes'] ?? null);

            $this->toastSuccess('مشتری به‌روزرسانی شد.');
        } else {
            $customer = User::query()->create([
                'name' => trim($data['name']),
                'mobile' => $data['mobile'],
                'email' => filled($data['email'] ?? null) ? trim($data['email']) : null,
                'password' => Hash::make($data['password']),
                'status' => $data['status'],
                'mobile_verified_at' => now(),
            ]);

            $this->syncProfile($customer, $data['name'], $data['notes'] ?? null);

            $this->toastSuccess('مشتری ایجاد شد.');
        }

        $this->redirect(route('admin.customers.index'), navigate: true);
    }

    protected function syncProfile(User $customer, string $name, ?string $notes): void
    {
        $profile = CustomerProfile::query()->firstOrCreate(
            ['user_id' => $customer->id],
            ['first_name' => trim($name), 'last_name' => '']
        );

        $profile->forceFill([
            'first_name' => trim($name),
            'notes' => $notes,
        ])->save();
    }

    public function render(): View
    {
        return view('livewire.admin.customers.customer-form');
    }
}
