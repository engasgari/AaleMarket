<?php

namespace App\Modules\Admin\Livewire\Inventory;

use App\Modules\Catalog\Models\Product;
use App\Modules\Inventory\Enums\WarehouseDocumentStatus;
use App\Modules\Inventory\Enums\WarehouseDocumentType;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Inventory\Models\WarehouseDocument;
use App\Modules\Inventory\Services\WarehouseDocumentService;
use App\Support\Helpers\JalaliDate;
use App\Support\Livewire\DispatchesToasts;
use Hekmatinasser\Verta\Verta;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Throwable;

#[Layout('layouts.admin')]
class DocumentForm extends Component
{
    use DispatchesToasts;

    public ?WarehouseDocument $document = null;

    public string $type = '';

    public int $warehouse_id = 0;

    public ?int $destination_warehouse_id = null;

    public string $supplier_name = '';

    public string $reference_number = '';

    /** Gregorian Y-m-d for backend */
    public string $document_date = '';

    /** Jalali Y/m/d for UI */
    public string $document_date_jalali = '';

    public string $notes = '';

    public bool $updatePurchasePrice = true;

    /** @var list<array{product_id: int, product_name: string, product_sku: ?string, quantity: int, unit_cost: int}> */
    public array $lines = [];

    public function mount(?WarehouseDocument $document = null): void
    {
        if ($document?->exists) {
            $this->authorize('inventory.view');
            $this->document = $document->load([
                'items',
                'warehouse',
                'destinationWarehouse',
                'creator',
                'submitter',
                'poster',
            ]);
            $this->fillFromDocument($this->document);
        } else {
            $this->authorize('inventory.update');
            $this->type = '';
            $this->updatePurchasePrice = false;
            $defaultWarehouse = Warehouse::query()->where('is_default', true)->where('is_active', true)->first()
                ?? Warehouse::query()->where('is_active', true)->orderBy('id')->first();
            $this->warehouse_id = (int) ($defaultWarehouse?->id ?? 0);
            $this->setDatesFromGregorian(now()->toDateString());
            $this->lines = [];
        }
    }

    public function updatedType(): void
    {
        if ($this->document) {
            return;
        }

        if ($this->type !== '' && WarehouseDocumentType::tryFrom($this->type) === null) {
            $this->type = '';
        }

        if ($this->type !== WarehouseDocumentType::Transfer->value) {
            $this->destination_warehouse_id = null;
        }

        $this->updatePurchasePrice = $this->type === WarehouseDocumentType::PurchaseIn->value;
    }

    public function updatedDocumentDateJalali(string $value): void
    {
        $value = trim($value);
        $this->document_date_jalali = $value;

        if ($value === '') {
            $this->document_date = '';

            return;
        }

        try {
            $this->document_date = Verta::parse($value)->datetime()->format('Y-m-d');
        } catch (Throwable) {
            // keep previous gregorian until valid jalali entered
        }
    }

    public function addProduct(int $productId): void
    {
        $this->authorize('inventory.update');
        $this->assertEditable();

        $product = Product::query()->findOrFail($productId);

        foreach ($this->lines as $line) {
            if ((int) $line['product_id'] === (int) $product->id) {
                $this->toastError('این محصول قبلاً در سند هست؛ تعداد همان ردیف را تغییر دهید.');

                return;
            }
        }

        $this->lines[] = [
            'product_id' => (int) $product->id,
            'product_name' => $product->name,
            'product_sku' => $product->sku,
            'quantity' => 1,
            'unit_cost' => (int) ($product->purchase_price ?? 0),
        ];

        $this->toastSuccess('«'.$product->name.'» به سند اضافه شد.');
    }

    public function removeLine(int $index): void
    {
        $this->authorize('inventory.update');
        $this->assertEditable();

        if (! isset($this->lines[$index])) {
            return;
        }

        unset($this->lines[$index]);
        $this->lines = array_values($this->lines);
    }

    public function increaseQty(int $index): void
    {
        $this->authorize('inventory.update');
        $this->assertEditable();
        if (! isset($this->lines[$index])) {
            return;
        }
        $this->lines[$index]['quantity'] = max(1, (int) $this->lines[$index]['quantity'] + 1);
    }

    public function decreaseQty(int $index): void
    {
        $this->authorize('inventory.update');
        $this->assertEditable();
        if (! isset($this->lines[$index])) {
            return;
        }
        $this->lines[$index]['quantity'] = max(1, (int) $this->lines[$index]['quantity'] - 1);
    }

    public function save(WarehouseDocumentService $documents): void
    {
        $this->authorize('inventory.update');
        $this->assertEditable();
        $payload = $this->validatedPayload();
        $type = WarehouseDocumentType::from($this->type);

        try {
            if ($this->document) {
                $this->document = $documents->updateEditable($this->document, $payload);
                $this->toastSuccess('تغییرات سند ذخیره شد.');
            } else {
                $this->document = $documents->createDraft($type, $payload, auth()->id());
                $this->toastSuccess('سند ایجاد شد.');
                $this->redirect(route('admin.inventory.documents.edit', $this->document), navigate: true);

                return;
            }
        } catch (ValidationException $e) {
            $this->toastValidation($e);
            throw $e;
        } catch (Throwable $e) {
            $this->toastThrowable($e);

            return;
        }

        $this->fillFromDocument($this->document);
        session()->flash('status', 'تغییرات سند ذخیره شد.');
    }

    /**
     * مرحله ۱: ثبت سند — بدون تغییر موجودی.
     */
    public function submit(WarehouseDocumentService $documents): void
    {
        $this->authorize('inventory.update');
        $this->assertEditable();
        $payload = $this->validatedPayload();
        $type = WarehouseDocumentType::from($this->type);

        try {
            if ($this->document) {
                $this->document = $documents->updateEditable($this->document, $payload);
            } else {
                $this->document = $documents->createDraft($type, $payload, auth()->id());
            }

            $this->document = $documents->submit($this->document, auth()->id());
        } catch (ValidationException $e) {
            $this->toastValidation($e);
            throw $e;
        } catch (Throwable $e) {
            $this->toastThrowable($e);

            return;
        }

        $message = 'سند ثبت شد و در انتظار تأیید است. موجودی هنوز تغییر نکرده.';
        $this->toastSuccess($message);
        session()->flash('status', $message);
        $this->redirect(route('admin.inventory.documents.edit', $this->document), navigate: true);
    }

    /**
     * مرحله ۲: تأیید و اعمال روی موجودی.
     */
    public function approve(WarehouseDocumentService $documents): void
    {
        $this->authorize('inventory.update');

        if (! $this->document) {
            $this->toastError('ابتدا سند را ذخیره و ثبت کنید.');

            return;
        }

        if (! $this->document->canApprove()) {
            throw ValidationException::withMessages([
                'status' => 'فقط سند «در انتظار تأیید» قابل تأیید است.',
            ]);
        }

        // آخرین تغییرات را قبل از تأیید ذخیره کن
        $this->assertEditable();
        $payload = $this->validatedPayload();
        $type = WarehouseDocumentType::from($this->type);

        try {
            $this->document = $documents->updateEditable($this->document, $payload);
            $this->document = $documents->approve(
                $this->document,
                auth()->id(),
                $type === WarehouseDocumentType::PurchaseIn && $this->updatePurchasePrice,
            );
        } catch (ValidationException $e) {
            $this->toastValidation($e);
            throw $e;
        } catch (Throwable $e) {
            $this->toastThrowable($e);

            return;
        }

        $message = match ($type) {
            WarehouseDocumentType::PurchaseIn => 'سند تأیید شد و موجودی افزایش یافت.',
            WarehouseDocumentType::StockOut => 'سند تأیید شد و موجودی کاهش یافت.',
            WarehouseDocumentType::Transfer => 'انتقال تأیید شد و موجودی جابه‌جا شد.',
        };

        $this->toastSuccess($message);
        session()->flash('status', $message);
        $this->redirect(route('admin.inventory.documents.edit', $this->document), navigate: true);
    }

    /**
     * سند تأییدشده را از تأیید خارج می‌کند تا دوباره ویرایش و ثبت شود.
     */
    public function unapprove(WarehouseDocumentService $documents): void
    {
        $this->authorize('inventory.update');

        if (! $this->document?->canUnapprove()) {
            throw ValidationException::withMessages([
                'status' => 'فقط سند تأییدشده را می‌توان از تأیید خارج کرد.',
            ]);
        }

        try {
            $this->document = $documents->unapprove($this->document, auth()->id());
        } catch (ValidationException $e) {
            $this->toastValidation($e);
            throw $e;
        } catch (Throwable $e) {
            $this->toastThrowable($e);

            return;
        }

        $message = 'تأیید سند لغو شد. موجودی برگشت و سند برای ویرایش و ثبت دوباره باز است.';
        $this->toastSuccess($message);
        session()->flash('status', $message);
        $this->redirect(route('admin.inventory.documents.edit', $this->document), navigate: true);
    }

    public function cancel(WarehouseDocumentService $documents): void
    {
        $this->authorize('inventory.update');

        if (! $this->document) {
            $this->redirect(route('admin.inventory.documents.index'), navigate: true);

            return;
        }

        $this->assertEditable();

        try {
            $documents->cancel($this->document);
        } catch (ValidationException $e) {
            $this->toastValidation($e);

            return;
        }

        $this->toastSuccess('سند لغو شد.');
        $this->redirect(route('admin.inventory.documents.index'), navigate: true);
    }

    public function getLinesTotalProperty(): int
    {
        return (int) collect($this->lines)->sum(fn ($line) => (int) $line['quantity'] * (int) $line['unit_cost']);
    }

    public function getIsEditableProperty(): bool
    {
        return ! $this->document || $this->document->isEditable();
    }

    public function getCanApproveProperty(): bool
    {
        return (bool) $this->document?->canApprove();
    }

    public function getCanUnapproveProperty(): bool
    {
        return (bool) $this->document?->canUnapprove();
    }

    public function render(): View
    {
        $typeEnum = WarehouseDocumentType::tryFrom($this->type);

        $title = $this->document
            ? 'سند '.$this->document->document_number
            : 'سند انبار جدید';

        $excludeProductIds = collect($this->lines)
            ->pluck('product_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        return view('livewire.admin.inventory.document-form', [
            'warehouses' => Warehouse::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'types' => WarehouseDocumentType::cases(),
            'typeEnum' => $typeEnum,
            'productSuggestUrl' => route('admin.orders.product-suggest'),
            'excludeProductIds' => $excludeProductIds,
        ])->title($title);
    }

    private function fillFromDocument(WarehouseDocument $document): void
    {
        $this->type = $document->type->value;
        $this->warehouse_id = (int) $document->warehouse_id;
        $this->destination_warehouse_id = $document->destination_warehouse_id
            ? (int) $document->destination_warehouse_id
            : null;
        $this->supplier_name = (string) ($document->supplier_name ?: '');
        $this->reference_number = (string) ($document->reference_number ?: '');
        $this->setDatesFromGregorian($document->document_date?->toDateString() ?? now()->toDateString());
        $this->notes = (string) ($document->notes ?: '');
        $this->updatePurchasePrice = $document->type === WarehouseDocumentType::PurchaseIn;
        $this->lines = $document->items->map(fn ($item) => [
            'product_id' => (int) $item->product_id,
            'product_name' => $item->product_name,
            'product_sku' => $item->product_sku,
            'quantity' => (int) $item->quantity,
            'unit_cost' => (int) $item->unit_cost,
        ])->values()->all();
    }

    private function setDatesFromGregorian(string $gregorian): void
    {
        $this->document_date = $gregorian;
        $this->document_date_jalali = JalaliDate::format($gregorian, 'Y/m/d') ?: Verta::now()->format('Y/m/d');
    }

    /**
     * @return array{
     *     warehouse_id: int,
     *     destination_warehouse_id: ?int,
     *     supplier_name: ?string,
     *     reference_number: ?string,
     *     document_date: string,
     *     notes: ?string,
     *     items: list<array{product_id: int, quantity: int, unit_cost: int}>
     * }
     */
    private function validatedPayload(): array
    {
        $this->syncGregorianFromJalali();

        $type = WarehouseDocumentType::tryFrom($this->type);

        $rules = [
            'type' => ['required', Rule::enum(WarehouseDocumentType::class)],
            'warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'destination_warehouse_id' => [
                Rule::requiredIf($type === WarehouseDocumentType::Transfer),
                'nullable',
                'integer',
                'exists:warehouses,id',
                'different:warehouse_id',
            ],
            'supplier_name' => ['nullable', 'string', 'max:255'],
            'reference_number' => ['nullable', 'string', 'max:120'],
            'document_date' => ['required', 'date'],
            'document_date_jalali' => ['required', 'string'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'lines.*.quantity' => ['required', 'integer', 'min:1'],
            'lines.*.unit_cost' => ['required', 'integer', 'min:0'],
        ];

        $this->validate($rules, [
            'type.required' => 'نوع سند را انتخاب کنید.',
            'lines.required' => 'حداقل یک کالا اضافه کنید.',
            'lines.min' => 'حداقل یک کالا اضافه کنید.',
            'document_date_jalali.required' => 'تاریخ سند را انتخاب کنید.',
            'destination_warehouse_id.required' => 'انبار مقصد را انتخاب کنید.',
            'destination_warehouse_id.different' => 'انبار مبدأ و مقصد نباید یکسان باشند.',
        ]);

        /** @var WarehouseDocumentType $type */
        $type = WarehouseDocumentType::from($this->type);

        return [
            'warehouse_id' => (int) $this->warehouse_id,
            'destination_warehouse_id' => $type === WarehouseDocumentType::Transfer
                ? (int) $this->destination_warehouse_id
                : null,
            'supplier_name' => $this->supplier_name !== '' ? $this->supplier_name : null,
            'reference_number' => $this->reference_number !== '' ? $this->reference_number : null,
            'document_date' => $this->document_date,
            'notes' => $this->notes !== '' ? $this->notes : null,
            'items' => collect($this->lines)->map(fn ($line) => [
                'product_id' => (int) $line['product_id'],
                'quantity' => (int) $line['quantity'],
                'unit_cost' => (int) $line['unit_cost'],
            ])->values()->all(),
        ];
    }

    private function syncGregorianFromJalali(): void
    {
        $value = trim($this->document_date_jalali);
        if ($value === '') {
            $this->document_date = '';

            return;
        }

        try {
            $this->document_date = Verta::parse($value)->datetime()->format('Y-m-d');
        } catch (Throwable) {
            throw ValidationException::withMessages([
                'document_date_jalali' => 'تاریخ شمسی معتبر نیست.',
            ]);
        }
    }

    private function assertEditable(): void
    {
        if ($this->document && ! $this->document->isEditable()) {
            throw ValidationException::withMessages([
                'status' => 'این سند قابل ویرایش نیست. فقط پیش‌نویس و در انتظار تأیید قابل ویرایش‌اند.',
            ]);
        }
    }
}
