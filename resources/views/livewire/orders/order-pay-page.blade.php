<div class="container-store py-10 sm:py-14">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold text-primary">پرداخت سفارش</h1>
            <p class="mt-1 text-sm text-ink-muted">{{ $order->order_number }} — مبلغ قابل پرداخت: <strong dir="ltr">{{ number_format($order->total_amount) }} {{ $currencyLabel }}</strong></p>
        </div>
        <a href="{{ route('account.orders.show', $order) }}" class="text-sm text-primary">بازگشت به سفارش</a>
    </div>

    @include('livewire.catalog.partials.flash')

    <div class="mt-8 grid gap-8 lg:grid-cols-3">
        <div class="lg:col-span-2 card-surface p-5 space-y-4">
            <h2 class="text-lg font-medium">روش پرداخت را انتخاب کنید</h2>

            @if ($errors->any())
                <div class="rounded-md border border-danger/30 bg-danger/10 px-3 py-2 text-sm text-danger">
                    {{ $errors->first() }}
                </div>
            @endif

            @forelse($paymentMethods as $method)
                <label class="flex gap-3 border border-line p-3 cursor-pointer {{ (int) $paymentMethodId === (int) $method->id ? 'border-primary bg-surface-secondary' : '' }}">
                    <input type="radio" wire:model.live="paymentMethodId" value="{{ $method->id }}">
                    <span class="text-sm leading-6">
                        <strong>{{ $method->name }}</strong>
                        <span class="text-xs text-ink-muted">({{ $method->typeLabel() }})</span>
                        @if($method->description)
                            <br><span class="text-ink-muted">{{ $method->description }}</span>
                        @endif
                    </span>
                </label>
            @empty
                <p class="text-sm text-ink-muted">روش پرداخت فعالی تعریف نشده است.</p>
            @endforelse
            @error('paymentMethodId') <p class="text-xs text-danger">{{ $message }}</p> @enderror

            @if($selectedPayment?->isCardTransfer())
                <div class="space-y-3 border-t border-line pt-4 text-sm">
                    <p class="font-medium">اطلاعات واریز</p>
                    <div class="grid gap-2 sm:grid-cols-2">
                        @if($selectedPayment->bank_name)
                            <div><span class="text-ink-muted">بانک:</span> {{ $selectedPayment->bank_name }}</div>
                        @endif
                        @if($selectedPayment->account_holder)
                            <div><span class="text-ink-muted">صاحب حساب:</span> {{ $selectedPayment->account_holder }}</div>
                        @endif
                        @if($selectedPayment->card_number)
                            <div><span class="text-ink-muted">شماره کارت:</span> <span dir="ltr">{{ $selectedPayment->card_number }}</span></div>
                        @endif
                        @if($selectedPayment->account_number)
                            <div><span class="text-ink-muted">شماره حساب:</span> <span dir="ltr">{{ $selectedPayment->account_number }}</span></div>
                        @endif
                        @if($selectedPayment->sheba)
                            <div class="sm:col-span-2"><span class="text-ink-muted">شبا:</span> <span dir="ltr">{{ $selectedPayment->sheba }}</span></div>
                        @endif
                        <div class="sm:col-span-2"><span class="text-ink-muted">مبلغ قابل پرداخت:</span> <strong>{{ number_format($order->total_amount) }} {{ $currencyLabel }}</strong></div>
                    </div>
                    @if($selectedPayment->instructions)
                        <p class="text-ink-muted whitespace-pre-line">{{ $selectedPayment->instructions }}</p>
                    @endif
                    <div>
                        <label class="label">کد پیگیری / ۴ رقم آخر کارت مبدأ</label>
                        <input class="input" wire:model="paymentReference" dir="ltr">
                        @error('payment_reference') <p class="text-xs text-danger mt-1">{{ $message }}</p> @enderror
                        @error('paymentReference') <p class="text-xs text-danger mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label">یادداشت پرداخت (اختیاری)</label>
                        <textarea class="input" rows="2" wire:model="paymentNote"></textarea>
                    </div>
                </div>
            @endif

            @if($selectedPayment?->isCash())
                <div class="space-y-3 border-t border-line pt-4 text-sm">
                    @if($selectedPayment->finance_phone)
                        <p><span class="text-ink-muted">تلفن مالی:</span> <span dir="ltr">{{ $selectedPayment->finance_phone }}</span></p>
                    @endif
                    @if($selectedPayment->instructions)
                        <p class="text-ink-muted whitespace-pre-line">{{ $selectedPayment->instructions }}</p>
                    @endif
                    <label class="flex items-start gap-2">
                        <input type="checkbox" wire:model="cashAcknowledged" class="mt-1">
                        <span>شرایط پرداخت نقدی را می‌پذیرم و برای هماهنگی اقدام می‌کنم.</span>
                    </label>
                    @error('cash_acknowledged') <p class="text-xs text-danger">{{ $message }}</p> @enderror
                    @error('cashAcknowledged') <p class="text-xs text-danger">{{ $message }}</p> @enderror
                    <div>
                        <label class="label">یادداشت پرداخت (اختیاری)</label>
                        <textarea class="input" rows="2" wire:model="paymentNote"></textarea>
                    </div>
                </div>
            @endif

            @if($selectedPayment?->isOnline() && $selectedPayment->instructions)
                <p class="text-sm text-ink-muted border-t border-line pt-4 whitespace-pre-line">{{ $selectedPayment->instructions }}</p>
            @endif

            <div class="pt-2">
                <button type="button" class="btn-primary" wire:click="submit" wire:loading.attr="disabled">
                    @if($selectedPayment?->isOnline())
                        پرداخت آنلاین
                    @elseif($selectedPayment?->isCardTransfer())
                        ثبت و اعلام واریز
                    @elseif($selectedPayment?->isCash())
                        ثبت پرداخت نقدی
                    @else
                        تأیید پرداخت
                    @endif
                </button>
            </div>
        </div>

        <aside class="card-surface p-5 h-fit space-y-3 text-sm">
            <h2 class="font-medium text-ink">خلاصه سفارش</h2>
            <div class="flex justify-between"><span class="text-ink-muted">شماره</span><span>{{ $order->order_number }}</span></div>
            <div class="flex justify-between"><span class="text-ink-muted">اقلام</span><span>{{ $order->items->count() }} قلم</span></div>
            <div class="flex justify-between"><span class="text-ink-muted">ارسال</span><span>{{ $order->shipping_method_name ?: '—' }}</span></div>
            <div class="flex justify-between border-t border-line pt-3 text-base font-semibold"><span>مبلغ نهایی</span><span dir="ltr">{{ number_format($order->total_amount) }} {{ $currencyLabel }}</span></div>
        </aside>
    </div>
</div>
