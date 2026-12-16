<div class="max-w-3xl space-y-4">
    <div>
        <h1 class="text-xl font-semibold text-ink">{{ $customer ? 'ویرایش مشتری' : 'مشتری جدید' }}</h1>
        <p class="mt-1 text-sm text-ink-muted">حساب فروشگاه — بدون نقش پنل مدیریت</p>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label class="label">نام</label>
            <input class="input" wire:model="name">
            @error('name') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label">موبایل</label>
            <input class="input" wire:model="mobile" dir="ltr" placeholder="09xxxxxxxxx">
            @error('mobile') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label">ایمیل (اختیاری)</label>
            <input class="input" type="email" wire:model="email" dir="ltr">
            @error('email') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label">وضعیت</label>
            <select class="input" wire:model="status">
                <option value="active">فعال</option>
                <option value="inactive">غیرفعال</option>
                <option value="banned">مسدود</option>
            </select>
            @error('status') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label">{{ $customer ? 'رمز عبور جدید (اختیاری)' : 'رمز عبور' }}</label>
            <input class="input" type="password" wire:model="password" dir="ltr" autocomplete="new-password">
            @error('password') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label">تأیید رمز عبور</label>
            <input class="input" type="password" wire:model="password_confirmation" dir="ltr" autocomplete="new-password">
        </div>
        <div class="sm:col-span-2">
            <label class="label">یادداشت داخلی</label>
            <textarea class="input" rows="3" wire:model="notes" placeholder="فقط برای تیم فروشگاه قابل مشاهده است"></textarea>
            @error('notes') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
        </div>
    </div>

    <div class="flex gap-2">
        <button type="button" class="btn-primary" wire:click="save">ذخیره</button>
        <a href="{{ route('admin.customers.index') }}" class="btn-secondary">بازگشت</a>
    </div>
</div>
