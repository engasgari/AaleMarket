<div class="max-w-3xl space-y-4">
    <div>
        <h1 class="text-xl font-semibold text-ink">{{ $user ? 'ویرایش کاربر' : 'کاربر جدید' }}</h1>
        <p class="mt-1 text-sm text-ink-muted">اطلاعات ورود و نقش‌های دسترسی پنل</p>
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
            <label class="label">{{ $user ? 'رمز عبور جدید (اختیاری)' : 'رمز عبور' }}</label>
            <input class="input" type="password" wire:model="password" dir="ltr" autocomplete="new-password">
            @error('password') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label">تأیید رمز عبور</label>
            <input class="input" type="password" wire:model="password_confirmation" dir="ltr" autocomplete="new-password">
        </div>
    </div>

    <div class="card-surface space-y-3 p-5">
        <h2 class="font-medium text-ink">نقش‌ها</h2>
        <p class="text-sm text-ink-muted">حداقل یک نقش انتخاب کنید. دسترسی‌ها از نقش‌ها گرفته می‌شوند.</p>
        <div class="grid gap-2 sm:grid-cols-2">
            @foreach($roles as $role)
                <label class="flex items-start gap-2 rounded-md border border-line px-3 py-2 text-sm">
                    <input
                        type="checkbox"
                        class="mt-0.5"
                        value="{{ $role->id }}"
                        wire:model="roleIds"
                    >
                    <span>
                        <span class="font-medium text-ink">{{ $role->label }}</span>
                        @if($role->description)
                            <span class="mt-0.5 block text-xs text-ink-muted">{{ $role->description }}</span>
                        @endif
                    </span>
                </label>
            @endforeach
        </div>
        @error('roleIds') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
        @error('roleIds.*') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
    </div>

    <div class="flex gap-2">
        <button type="button" class="btn-primary" wire:click="save">ذخیره</button>
        <a href="{{ route('admin.users.index') }}" class="btn-secondary">بازگشت</a>
    </div>
</div>
