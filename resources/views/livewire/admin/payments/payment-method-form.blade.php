<div class="max-w-3xl space-y-4">
    <div>
        <h1 class="text-xl font-semibold text-ink">{{ $paymentMethod ? 'ویرایش روش پرداخت' : 'روش پرداخت جدید' }}</h1>
        <p class="mt-1 text-sm text-ink-muted">تنظیمات نمایش در تسویه حساب و اطلاعات حساب بانکی</p>
    </div>

    @if (session('status'))
        <div class="border border-success/30 bg-success/10 px-4 py-3 text-sm text-success">{{ session('status') }}</div>
    @endif

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label class="label">نام</label>
            <input class="input" wire:model="name">
            @error('name') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label">کد</label>
            <input class="input" wire:model="code" dir="ltr">
            @error('code') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label">نوع</label>
            <select class="input" wire:model.live="type">
                @foreach($typeOptions as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
            @error('type') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label">ترتیب نمایش</label>
            <input type="number" class="input" wire:model="sort_order" dir="ltr" min="0">
            @error('sort_order') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
        </div>
        <div class="sm:col-span-2">
            <label class="label">توضیح کوتاه</label>
            <textarea class="input" rows="2" wire:model="description"></textarea>
            @error('description') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
        </div>
        <label class="flex items-center gap-2 text-sm sm:col-span-2">
            <input type="checkbox" wire:model="is_active"> فعال در فروشگاه
        </label>
    </div>

    @if($type === 'card_transfer')
        <div class="card-surface space-y-4 p-5">
            <h2 class="font-medium text-ink">اطلاعات کارت به کارت</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label">نام بانک</label>
                    <input class="input" wire:model="bank_name">
                    @error('bank_name') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label">صاحب حساب</label>
                    <input class="input" wire:model="account_holder">
                    @error('account_holder') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label">شماره کارت</label>
                    <input class="input" wire:model="card_number" dir="ltr">
                    @error('card_number') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label">شماره حساب</label>
                    <input class="input" wire:model="account_number" dir="ltr">
                    @error('account_number') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-2">
                    <label class="label">شبا</label>
                    <input class="input" wire:model="sheba" dir="ltr" placeholder="IR...">
                    @error('sheba') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>
    @endif

    @if($type === 'cash')
        <div class="card-surface space-y-4 p-5">
            <h2 class="font-medium text-ink">هماهنگی نقدی</h2>
            <div>
                <label class="label">تلفن واحد مالی</label>
                <input class="input" wire:model="finance_phone" dir="ltr">
                @error('finance_phone') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>
        </div>
    @endif

    <div>
        <label class="label">دستورالعمل نمایش به مشتری</label>
        <textarea class="input" rows="4" wire:model="instructions"></textarea>
        @error('instructions') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
    </div>

    <div class="flex gap-2">
        <button type="button" class="btn-primary" wire:click="save">ذخیره</button>
        <a href="{{ route('admin.payment-methods.index') }}" class="btn-secondary">بازگشت</a>
    </div>
</div>
