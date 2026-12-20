@php
    use App\Support\Helpers\JalaliDate;
@endphp

<div>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold text-ink">اسناد انبار</h1>
            <p class="mt-1 text-sm text-ink-muted">ورود، خروج و انتقال بین انبارها</p>
        </div>
        <a href="{{ route('admin.inventory.documents.create') }}" class="btn-primary">سند انبار</a>
    </div>

    @if (session('status'))
        <div class="mb-4 border border-line bg-surface px-4 py-3 text-sm">{{ session('status') }}</div>
    @endif

    <div class="mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4 max-w-5xl">
        <input type="search" wire:model.live.debounce.400ms="search" class="input" placeholder="شماره سند، تأمین‌کننده یا فاکتور...">
        <select wire:model.live="docType" class="input">
            <option value="">همه انواع</option>
            @foreach($types as $t)
                <option value="{{ $t->value }}">{{ $t->label() }}</option>
            @endforeach
        </select>
        <select wire:model.live="status" class="input">
            <option value="">همه وضعیت‌ها</option>
            @foreach($statuses as $st)
                <option value="{{ $st->value }}">{{ $st->label() }}</option>
            @endforeach
        </select>
        <select wire:model.live="warehouseId" class="input">
            <option value="">همه انبارها</option>
            @foreach($warehouses as $warehouse)
                <option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>
            @endforeach
        </select>
    </div>

    <div class="card-surface overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="border-b border-line bg-surface-secondary text-ink-muted">
                <tr>
                    <th class="px-4 py-3 text-right font-medium">شماره سند</th>
                    <th class="px-4 py-3 text-right font-medium">نوع</th>
                    <th class="px-4 py-3 text-right font-medium">انبار</th>
                    <th class="px-4 py-3 text-right font-medium">تاریخ</th>
                    <th class="px-4 py-3 text-right font-medium">طرف حساب</th>
                    <th class="px-4 py-3 text-right font-medium">ردیف</th>
                    <th class="px-4 py-3 text-right font-medium">مبلغ</th>
                    <th class="px-4 py-3 text-right font-medium">وضعیت</th>
                    <th class="px-4 py-3 text-right font-medium"></th>
                </tr>
            </thead>
            <tbody>
                @forelse($documents as $doc)
                    <tr class="border-b border-line" wire:key="doc-{{ $doc->id }}">
                        <td class="px-4 py-3 font-medium" dir="ltr">{{ $doc->document_number }}</td>
                        <td class="px-4 py-3">{{ $doc->type->label() }}</td>
                        <td class="px-4 py-3">
                            {{ $doc->warehouse?->name }}
                            @if($doc->destinationWarehouse)
                                <div class="text-xs text-ink-muted">→ {{ $doc->destinationWarehouse->name }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3">{{ JalaliDate::format($doc->document_date, 'Y/m/d') }}</td>
                        <td class="px-4 py-3">{{ $doc->supplier_name ?: '—' }}</td>
                        <td class="px-4 py-3" dir="ltr">{{ $doc->items_count }}</td>
                        <td class="px-4 py-3" dir="ltr">{{ number_format($doc->total_amount) }}</td>
                        <td class="px-4 py-3">
                            <span @class([
                                'text-xs font-medium',
                                'text-primary' => $doc->isPosted(),
                                'text-amber-700' => $doc->isSubmitted(),
                                'text-ink-muted' => $doc->isDraft(),
                                'text-danger' => $doc->status->value === 'cancelled',
                            ])>{{ $doc->status->label() }}</span>
                        </td>
                        <td class="px-4 py-3">
                            <a href="{{ route('admin.inventory.documents.edit', $doc) }}" class="btn-ghost">
                                {{ $doc->isEditable() ? 'ویرایش' : 'مشاهده' }}
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="px-4 py-8 text-center text-ink-muted">سندی ثبت نشده است.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $documents->links() }}</div>
</div>
