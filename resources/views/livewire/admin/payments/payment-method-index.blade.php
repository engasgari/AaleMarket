<div>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold text-ink">روش‌های پرداخت</h1>
            <p class="mt-1 text-sm text-ink-muted">مدیریت نقدی، آنلاین و کارت به کارت</p>
        </div>
        <a href="{{ route('admin.payment-methods.create') }}" class="btn-primary">روش جدید</a>
    </div>

    @if (session('status'))
        <div class="mb-4 border border-success/30 bg-success/10 px-4 py-3 text-sm text-success">{{ session('status') }}</div>
    @endif

    <div class="card-surface overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="border-b border-line bg-surface-secondary text-ink-muted">
                <tr>
                    <th class="px-4 py-3 text-right font-medium">نام</th>
                    <th class="px-4 py-3 text-right font-medium">نوع</th>
                    <th class="px-4 py-3 text-right font-medium">کد</th>
                    <th class="px-4 py-3 text-right font-medium">ترتیب</th>
                    <th class="px-4 py-3 text-right font-medium">وضعیت</th>
                    <th class="px-4 py-3 text-right font-medium"></th>
                </tr>
            </thead>
            <tbody>
                @forelse($methods as $method)
                    <tr class="border-b border-line" wire:key="pm-{{ $method->id }}">
                        <td class="px-4 py-3">{{ $method->name }}</td>
                        <td class="px-4 py-3">{{ $method->typeLabel() }}</td>
                        <td class="px-4 py-3" dir="ltr">{{ $method->code }}</td>
                        <td class="px-4 py-3" dir="ltr">{{ $method->sort_order }}</td>
                        <td class="px-4 py-3">{{ $method->is_active ? 'فعال' : 'غیرفعال' }}</td>
                        <td class="px-4 py-3">
                            <a href="{{ route('admin.payment-methods.edit', $method) }}" class="btn-ghost">ویرایش</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-ink-muted">روش پرداختی تعریف نشده است.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $methods->links() }}</div>
</div>
