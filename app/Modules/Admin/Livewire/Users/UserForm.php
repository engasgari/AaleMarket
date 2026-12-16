<?php

namespace App\Modules\Admin\Livewire\Users;

use App\Models\User;
use App\Modules\Identity\Models\Role;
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
#[Title('کاربر')]
class UserForm extends Component
{
    use DispatchesToasts;

    public ?User $user = null;

    public string $name = '';

    public string $mobile = '';

    public ?string $email = null;

    public string $password = '';

    public string $password_confirmation = '';

    public string $status = 'active';

    /** @var list<int> */
    public array $roleIds = [];

    public function mount(?User $user = null): void
    {
        $this->user = $user?->exists ? $user : null;

        if ($this->user) {
            $this->authorize('users.update');

            abort_unless($this->user->isStaff(), 404);

            $this->name = (string) $this->user->name;
            $this->mobile = (string) ($this->user->mobile ?? '');
            $this->email = $this->user->email;
            $this->status = (string) ($this->user->status ?? 'active');
            $this->roleIds = $this->user->roles()->pluck('roles.id')->map(fn ($id) => (int) $id)->all();
        } else {
            $this->authorize('users.create');
        }
    }

    public function save(): void
    {
        $this->user ? $this->authorize('users.update') : $this->authorize('users.create');

        $userId = $this->user?->id;

        $rules = [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'mobile' => [
                'required',
                'regex:/^09\d{9}$/',
                Rule::unique('users', 'mobile')->ignore($userId),
            ],
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'status' => ['required', Rule::in(['active', 'inactive', 'banned'])],
            'roleIds' => ['required', 'array', 'min:1'],
            'roleIds.*' => ['integer', 'exists:roles,id'],
        ];

        if (! $this->user) {
            $rules['password'] = ['required', 'confirmed', Password::min(8)];
        } elseif ($this->password !== '') {
            $rules['password'] = ['confirmed', Password::min(8)];
        }

        try {
            $data = $this->validate($rules, [
                'mobile.regex' => 'فرمت شماره موبایل صحیح نیست.',
                'mobile.unique' => 'این شماره موبایل قبلاً ثبت شده است.',
                'email.unique' => 'این ایمیل قبلاً ثبت شده است.',
                'roleIds.required' => 'حداقل یک نقش انتخاب کنید.',
                'roleIds.min' => 'حداقل یک نقش انتخاب کنید.',
                'password.confirmed' => 'تأیید رمز عبور مطابقت ندارد.',
            ]);
        } catch (ValidationException $e) {
            $this->toastValidation($e);
            throw $e;
        }

        $roleIds = collect($data['roleIds'])->map(fn ($id) => (int) $id)->unique()->values()->all();

        if ($this->user) {
            $this->guardRoleChanges($roleIds);

            $payload = [
                'name' => $data['name'],
                'mobile' => $data['mobile'],
                'email' => $data['email'] ?: null,
                'status' => $data['status'],
            ];

            if ($this->password !== '') {
                $payload['password'] = Hash::make($this->password);
            }

            $this->user->update($payload);
            $this->user->roles()->sync($roleIds);

            $this->toastSuccess('کاربر به‌روزرسانی شد.');
        } else {
            $user = User::query()->create([
                'name' => $data['name'],
                'mobile' => $data['mobile'],
                'email' => $data['email'] ?: null,
                'password' => Hash::make($data['password']),
                'status' => $data['status'],
                'mobile_verified_at' => now(),
            ]);

            $user->roles()->sync($roleIds);

            $this->toastSuccess('کاربر ایجاد شد.');
        }

        $this->redirect(route('admin.users.index'), navigate: true);
    }

    /**
     * @param  list<int>  $roleIds
     */
    protected function guardRoleChanges(array $roleIds): void
    {
        if (! $this->user) {
            return;
        }

        $actor = auth()->user();
        if (! $actor instanceof User) {
            return;
        }

        $superAdminRole = Role::query()->where('name', 'super_admin')->first();
        if (! $superAdminRole) {
            return;
        }

        $hadSuper = $this->user->hasRole('super_admin');
        $willHaveSuper = in_array((int) $superAdminRole->id, $roleIds, true);

        if ($hadSuper && ! $willHaveSuper) {
            $otherSuperCount = User::query()
                ->whereHas('roles', fn ($q) => $q->where('name', 'super_admin'))
                ->where('id', '!=', $this->user->id)
                ->count();

            if ($otherSuperCount === 0) {
                $this->toastError('نمی‌توانید آخرین مدیر ارشد را از نقش خود خارج کنید.');
                throw ValidationException::withMessages([
                    'roleIds' => 'نمی‌توانید آخرین مدیر ارشد را از نقش خود خارج کنید.',
                ]);
            }

            if ($actor->id === $this->user->id) {
                $this->toastError('نمی‌توانید نقش مدیر ارشد خود را حذف کنید.');
                throw ValidationException::withMessages([
                    'roleIds' => 'نمی‌توانید نقش مدیر ارشد خود را حذف کنید.',
                ]);
            }
        }
    }

    public function render(): View
    {
        $roles = Role::query()->orderBy('label')->get();

        return view('livewire.admin.users.user-form', [
            'roles' => $roles,
        ]);
    }
}
