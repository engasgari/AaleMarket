<div>
    <div class="mb-6">
        <h1 class="text-xl font-semibold text-ink">سفارش‌ها</h1>
    </div>

    @if (session('status'))
        <div class="mb-4 border border-line bg-surface px-4 py-3 text-sm">{{ session('status') }}</div>
    @endif

    <div class="mb-4 grid gap-3 sm:grid-cols-2 max-w-2xl">
        <input type="search" wire:model.live.debounce.400ms="search" class="input" placeholder="شماره سفارش یا موبایل...">
        <select wire:model.live="status" class="input">
            <option value="">همه وضعیت‌ها</option>
            @foreach($statuses as $st)
                <option value="{{ $st->value }}">{{ \App\Modules\Admin\Livewire\Orders\OrderIndex::statusLabel($st) }}</option>
            @endforeach
        </select>
    </div>

    <div class="card-surface overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="border-b border-line bg-surface-secondary text-ink-muted">
                <tr>
                    <th class="px-4 py-3 text-right font-medium">شماره</th>
                    <th class="px-4 py-3 text-right font-medium">مشتری</th>
                    <th class="px-4 py-3 text-right font-medium">مبلغ</th>
                    <th class="px-4 py-3 text-right font-medium">وضعیت</th>
                    <th class="px-4 py-3 text-right font-medium">تاریخ</th>
                    <th class="px-4 py-3 text-right font-medium"></th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $order)
                    <tr class="border-b border-line">
                        <td class="px-4 py-3" dir="ltr">
                            {{ $order->order_number }}
                            @if($order->customer_hidden_at)
                                <span class="ms-1 inline-flex rounded bg-ink-muted/10 px-1.5 py-0.5 text-[10px] text-ink-muted">مخفی از مشتری</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">{{ $order->user?->name }} <span class="text-xs text-ink-muted" dir="ltr">{{ $order->user?->mobile }}</span></td>
                        <td class="px-4 py-3">{{ number_format($order->total_amount) }} ریال</td>
                        <td class="px-4 py-3">{{ \App\Modules\Admin\Livewire\Orders\OrderIndex::statusLabel($order->status) }}</td>
                        <td class="px-4 py-3 text-xs">{{ \App\Support\Helpers\JalaliDate::format($order->created_at) }}</td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap items-center gap-1">
                                @can('orders.update')
                                    <a href="{{ route('admin.orders.show', $order) }}" class="btn-ghost">ویرایش</a>
                                @else
                                    <a href="{{ route('admin.orders.show', $order) }}" class="btn-ghost">جزئیات</a>
                                @endcan
                                @can('orders.delete')
                                    <button
                                        type="button"
                                        class="btn-ghost text-danger"
                                        wire:click="deleteOrder({{ $order->id }})"
                                        wire:confirm="سفارش {{ $order->order_number }} حذف شود؟ موجودی رزرو یا فروخته‌شده به انبار برمی‌گردد."
                                        wire:loading.attr="disabled"
                                    >حذف</button>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-ink-muted">سفارشی یافت نشد.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $orders->links() }}</div>
</div>
