<div>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold text-ink">مشتریان</h1>
            <p class="mt-1 text-sm text-ink-muted">حساب‌های فروشگاه بدون نقش پنل — جدا از کاربران مدیریت</p>
        </div>
        @can('customers.create')
            <a href="{{ route('admin.customers.create') }}" class="btn-primary">مشتری جدید</a>
        @endcan
    </div>

    <div class="mb-4 max-w-sm">
        <input type="search" wire:model.live.debounce.400ms="search" class="input" placeholder="نام، موبایل یا ایمیل...">
    </div>

    <div class="card-surface overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="border-b border-line bg-surface-secondary text-ink-muted">
                <tr>
                    <th class="px-4 py-3 text-right font-medium">نام</th>
                    <th class="px-4 py-3 text-right font-medium">موبایل</th>
                    <th class="px-4 py-3 text-right font-medium">سفارش‌ها</th>
                    <th class="px-4 py-3 text-right font-medium">وضعیت</th>
                    <th class="px-4 py-3 text-right font-medium"></th>
                </tr>
            </thead>
            <tbody>
                @forelse($customers as $customer)
                    <tr class="border-b border-line" wire:key="customer-{{ $customer->id }}">
                        <td class="px-4 py-3">{{ $customer->name }}</td>
                        <td class="px-4 py-3" dir="ltr">{{ $customer->mobile }}</td>
                        <td class="px-4 py-3">{{ $customer->orders_count }}</td>
                        <td class="px-4 py-3">
                            @php
                                $statusLabel = match ($customer->status) {
                                    'active' => 'فعال',
                                    'inactive' => 'غیرفعال',
                                    'banned' => 'مسدود',
                                    default => $customer->status,
                                };
                            @endphp
                            {{ $statusLabel }}
                        </td>
                        <td class="px-4 py-3">
                            @can('customers.update')
                                <a href="{{ route('admin.customers.edit', $customer) }}" class="btn-ghost">ویرایش</a>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-ink-muted">مشتری‌ای یافت نشد.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $customers->links() }}</div>
</div>
