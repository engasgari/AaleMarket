<?php

namespace App\Modules\Inventory\Services;

use App\Modules\Catalog\Models\Product;
use App\Modules\Inventory\Enums\WarehouseDocumentStatus;
use App\Modules\Inventory\Enums\WarehouseDocumentType;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Inventory\Models\WarehouseDocument;
use App\Modules\Inventory\Models\WarehouseDocumentItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class WarehouseDocumentService
{
    public function __construct(
        private InventoryService $inventory,
    ) {}

    /**
     * @param  array{
     *     warehouse_id: int,
     *     destination_warehouse_id?: ?int,
     *     supplier_name?: ?string,
     *     reference_number?: ?string,
     *     document_date: string,
     *     notes?: ?string,
     *     items: list<array{product_id: int, product_variant_id?: ?int, quantity: int, unit_cost?: int, notes?: ?string}>
     * }  $data
     */
    public function createDraft(WarehouseDocumentType $type, array $data, ?int $userId = null): WarehouseDocument
    {
        return DB::transaction(function () use ($type, $data, $userId) {
            [$warehouseId, $destinationId] = $this->resolveWarehouses($type, $data);
            $items = $this->normalizeItems($data['items'] ?? []);

            $document = WarehouseDocument::query()->create([
                'document_number' => $this->generateDocumentNumber($type),
                'type' => $type,
                'status' => WarehouseDocumentStatus::Draft,
                'warehouse_id' => $warehouseId,
                'destination_warehouse_id' => $destinationId,
                'supplier_name' => $this->nullableString($data['supplier_name'] ?? null),
                'reference_number' => $this->nullableString($data['reference_number'] ?? null),
                'document_date' => $data['document_date'],
                'total_amount' => $this->sumLineTotals($items),
                'notes' => $this->nullableString($data['notes'] ?? null),
                'created_by' => $userId,
            ]);

            $this->syncItems($document, $items);

            return $document->fresh(['items', 'warehouse', 'destinationWarehouse', 'creator']);
        });
    }

    /**
     * @param  array{
     *     warehouse_id: int,
     *     destination_warehouse_id?: ?int,
     *     supplier_name?: ?string,
     *     reference_number?: ?string,
     *     document_date: string,
     *     notes?: ?string,
     *     items: list<array{product_id: int, product_variant_id?: ?int, quantity: int, unit_cost?: int, notes?: ?string}>
     * }  $data
     */
    public function updateEditable(WarehouseDocument $document, array $data): WarehouseDocument
    {
        $this->assertEditable($document);

        return DB::transaction(function () use ($document, $data) {
            [$warehouseId, $destinationId] = $this->resolveWarehouses($document->type, $data);
            $items = $this->normalizeItems($data['items'] ?? []);

            $document->forceFill([
                'warehouse_id' => $warehouseId,
                'destination_warehouse_id' => $destinationId,
                'supplier_name' => $this->nullableString($data['supplier_name'] ?? null),
                'reference_number' => $this->nullableString($data['reference_number'] ?? null),
                'document_date' => $data['document_date'],
                'total_amount' => $this->sumLineTotals($items),
                'notes' => $this->nullableString($data['notes'] ?? null),
            ])->save();

            $document->items()->delete();
            $this->syncItems($document, $items);

            return $document->fresh(['items', 'warehouse', 'destinationWarehouse', 'creator', 'submitter']);
        });
    }

    /** @deprecated Use updateEditable() */
    public function updateDraft(WarehouseDocument $document, array $data): WarehouseDocument
    {
        return $this->updateEditable($document, $data);
    }

    /**
     * مرحله ۱: ثبت سند — بدون تغییر موجودی، منتظر تأیید می‌ماند.
     */
    public function submit(WarehouseDocument $document, ?int $userId = null): WarehouseDocument
    {
        $this->assertEditable($document);

        $document->loadMissing('items');

        if ($document->items->isEmpty()) {
            throw ValidationException::withMessages([
                'items' => 'سند باید حداقل یک ردیف کالا داشته باشد.',
            ]);
        }

        if ($document->status === WarehouseDocumentStatus::Submitted) {
            return $document->fresh(['items', 'warehouse', 'destinationWarehouse', 'creator', 'submitter']);
        }

        $document->forceFill([
            'status' => WarehouseDocumentStatus::Submitted,
            'submitted_by' => $userId,
            'submitted_at' => now(),
        ])->save();

        return $document->fresh(['items', 'warehouse', 'destinationWarehouse', 'creator', 'submitter']);
    }

    /**
     * مرحله ۲: تأیید سند و اعمال روی موجودی.
     */
    public function approve(WarehouseDocument $document, ?int $userId = null, bool $updatePurchasePrice = true): WarehouseDocument
    {
        $document->loadMissing(['items', 'warehouse', 'destinationWarehouse']);

        if ($document->items->isEmpty()) {
            throw ValidationException::withMessages([
                'items' => 'سند باید حداقل یک ردیف کالا داشته باشد.',
            ]);
        }

        return DB::transaction(function () use ($document, $userId, $updatePurchasePrice) {
            $document = WarehouseDocument::query()->whereKey($document->id)->lockForUpdate()->firstOrFail();

            if ($document->status !== WarehouseDocumentStatus::Submitted) {
                throw ValidationException::withMessages([
                    'status' => 'فقط سند «در انتظار تأیید» قابل تأیید و اعمال موجودی است. ابتدا سند را ثبت کنید.',
                ]);
            }

            $document->load(['items', 'warehouse', 'destinationWarehouse']);
            $note = $document->type->shortLabel().' '.$document->document_number;

            try {
                foreach ($document->items as $item) {
                    $variantId = $item->product_variant_id ? (int) $item->product_variant_id : null;

                    match ($document->type) {
                        WarehouseDocumentType::PurchaseIn => $this->inventory->stockIn(
                            (int) $document->warehouse_id,
                            (int) $item->product_id,
                            (int) $item->quantity,
                            $variantId,
                            $note,
                            $userId,
                            WarehouseDocument::class,
                            (int) $document->id,
                        ),
                        WarehouseDocumentType::StockOut => $this->inventory->stockOut(
                            (int) $document->warehouse_id,
                            (int) $item->product_id,
                            (int) $item->quantity,
                            $variantId,
                            $note,
                            $userId,
                            WarehouseDocument::class,
                            (int) $document->id,
                        ),
                        WarehouseDocumentType::Transfer => $this->inventory->transfer(
                            (int) $document->warehouse_id,
                            (int) $document->destination_warehouse_id,
                            (int) $item->product_id,
                            (int) $item->quantity,
                            $variantId,
                            $userId,
                            $note,
                            WarehouseDocument::class,
                            (int) $document->id,
                        ),
                    };

                    if (
                        $document->type === WarehouseDocumentType::PurchaseIn
                        && $updatePurchasePrice
                        && (int) $item->unit_cost > 0
                    ) {
                        Product::query()->whereKey($item->product_id)->update([
                            'purchase_price' => (int) $item->unit_cost,
                        ]);
                    }
                }
            } catch (RuntimeException $e) {
                throw ValidationException::withMessages([
                    'items' => $e->getMessage(),
                ]);
            } catch (Throwable $e) {
                throw ValidationException::withMessages([
                    'items' => $e->getMessage() ?: 'اعمال موجودی با خطا مواجه شد.',
                ]);
            }

            $document->forceFill([
                'status' => WarehouseDocumentStatus::Posted,
                'posted_by' => $userId,
                'posted_at' => now(),
            ])->save();

            return $document->fresh(['items', 'warehouse', 'destinationWarehouse', 'creator', 'submitter', 'poster']);
        });
    }

    /** @deprecated Use approve() — kept for old callers */
    public function post(WarehouseDocument $document, ?int $userId = null, bool $updatePurchasePrice = true): WarehouseDocument
    {
        if ($document->isDraft()) {
            $document = $this->submit($document, $userId);
        }

        return $this->approve($document, $userId, $updatePurchasePrice);
    }

    /**
     * لغو تأیید: اثر سند روی موجودی برمی‌گردد و سند دوباره پیش‌نویس می‌شود.
     */
    public function unapprove(WarehouseDocument $document, ?int $userId = null): WarehouseDocument
    {
        return DB::transaction(function () use ($document, $userId) {
            $document = WarehouseDocument::query()->whereKey($document->id)->lockForUpdate()->firstOrFail();

            if ($document->status !== WarehouseDocumentStatus::Posted) {
                throw ValidationException::withMessages([
                    'status' => 'فقط سند تأییدشده را می‌توان از تأیید خارج کرد.',
                ]);
            }

            $document->load('items');
            $note = 'برگشت تأیید '.$document->type->shortLabel().' '.$document->document_number;

            try {
                foreach ($document->items as $item) {
                    $variantId = $item->product_variant_id ? (int) $item->product_variant_id : null;

                    match ($document->type) {
                        WarehouseDocumentType::PurchaseIn => $this->inventory->stockOut(
                            (int) $document->warehouse_id,
                            (int) $item->product_id,
                            (int) $item->quantity,
                            $variantId,
                            $note,
                            $userId,
                            WarehouseDocument::class,
                            (int) $document->id,
                        ),
                        WarehouseDocumentType::StockOut => $this->inventory->stockIn(
                            (int) $document->warehouse_id,
                            (int) $item->product_id,
                            (int) $item->quantity,
                            $variantId,
                            $note,
                            $userId,
                            WarehouseDocument::class,
                            (int) $document->id,
                        ),
                        WarehouseDocumentType::Transfer => $this->inventory->transfer(
                            (int) $document->destination_warehouse_id,
                            (int) $document->warehouse_id,
                            (int) $item->product_id,
                            (int) $item->quantity,
                            $variantId,
                            $userId,
                            $note,
                            WarehouseDocument::class,
                            (int) $document->id,
                        ),
                    };
                }
            } catch (RuntimeException $e) {
                throw ValidationException::withMessages([
                    'items' => $e->getMessage(),
                ]);
            } catch (Throwable $e) {
                throw ValidationException::withMessages([
                    'items' => $e->getMessage() ?: 'برگشت موجودی با خطا مواجه شد.',
                ]);
            }

            $document->forceFill([
                'status' => WarehouseDocumentStatus::Draft,
                'submitted_by' => null,
                'submitted_at' => null,
                'posted_by' => null,
                'posted_at' => null,
            ])->save();

            return $document->fresh(['items', 'warehouse', 'destinationWarehouse', 'creator', 'submitter', 'poster']);
        });
    }

    public function cancel(WarehouseDocument $document): WarehouseDocument
    {
        $this->assertEditable($document);

        $document->forceFill([
            'status' => WarehouseDocumentStatus::Cancelled,
        ])->save();

        return $document->fresh(['items', 'warehouse', 'destinationWarehouse']);
    }

    /** @deprecated Use cancel() */
    public function cancelDraft(WarehouseDocument $document): WarehouseDocument
    {
        return $this->cancel($document);
    }

    /**
     * @param  array{warehouse_id: int, destination_warehouse_id?: ?int}  $data
     * @return array{0: int, 1: ?int}
     */
    private function resolveWarehouses(WarehouseDocumentType $type, array $data): array
    {
        $warehouse = Warehouse::query()
            ->whereKey((int) $data['warehouse_id'])
            ->where('is_active', true)
            ->first();

        if (! $warehouse) {
            throw ValidationException::withMessages([
                'warehouse_id' => 'انبار انتخاب‌شده معتبر نیست.',
            ]);
        }

        if (! $type->isTransfer()) {
            return [(int) $warehouse->id, null];
        }

        $destinationId = (int) ($data['destination_warehouse_id'] ?? 0);
        $destination = Warehouse::query()
            ->whereKey($destinationId)
            ->where('is_active', true)
            ->first();

        if (! $destination) {
            throw ValidationException::withMessages([
                'destination_warehouse_id' => 'انبار مقصد را انتخاب کنید.',
            ]);
        }

        if ((int) $destination->id === (int) $warehouse->id) {
            throw ValidationException::withMessages([
                'destination_warehouse_id' => 'انبار مبدأ و مقصد نباید یکسان باشند.',
            ]);
        }

        return [(int) $warehouse->id, (int) $destination->id];
    }

    private function assertEditable(WarehouseDocument $document): void
    {
        if (! $document->isEditable()) {
            throw ValidationException::withMessages([
                'status' => 'فقط اسناد پیش‌نویس یا در انتظار تأیید قابل ویرایش هستند.',
            ]);
        }
    }

    /**
     * @param  list<array{product_id: int, product_variant_id?: ?int, quantity: int, unit_cost?: int, notes?: ?string}>  $items
     * @return list<array{product_id: int, product_variant_id: ?int, product_name: string, product_sku: ?string, quantity: int, unit_cost: int, line_total: int, notes: ?string}>
     */
    private function normalizeItems(array $items): array
    {
        if ($items === []) {
            throw ValidationException::withMessages([
                'items' => 'حداقل یک کالا به سند اضافه کنید.',
            ]);
        }

        $normalized = [];
        $seen = [];

        foreach ($items as $index => $row) {
            $productId = (int) ($row['product_id'] ?? 0);
            $quantity = (int) ($row['quantity'] ?? 0);
            $unitCost = max(0, (int) ($row['unit_cost'] ?? 0));
            $variantId = isset($row['product_variant_id']) && $row['product_variant_id'] !== '' && $row['product_variant_id'] !== null
                ? (int) $row['product_variant_id']
                : null;

            if ($productId < 1) {
                throw ValidationException::withMessages([
                    "items.$index.product_id" => 'محصول ردیف '.($index + 1).' نامعتبر است.',
                ]);
            }

            if ($quantity < 1) {
                throw ValidationException::withMessages([
                    "items.$index.quantity" => 'تعداد ردیف '.($index + 1).' باید حداقل ۱ باشد.',
                ]);
            }

            $key = $productId.':'.($variantId ?? 0);
            if (isset($seen[$key])) {
                throw ValidationException::withMessages([
                    'items' => 'کالای تکراری در سند مجاز نیست. تعداد همان ردیف را افزایش دهید.',
                ]);
            }
            $seen[$key] = true;

            $product = Product::query()->find($productId);
            if (! $product) {
                throw ValidationException::withMessages([
                    "items.$index.product_id" => 'محصول ردیف '.($index + 1).' پیدا نشد.',
                ]);
            }

            $normalized[] = [
                'product_id' => $productId,
                'product_variant_id' => $variantId,
                'product_name' => $product->name,
                'product_sku' => $product->sku,
                'quantity' => $quantity,
                'unit_cost' => $unitCost,
                'line_total' => $quantity * $unitCost,
                'notes' => $this->nullableString($row['notes'] ?? null),
            ];
        }

        return $normalized;
    }

    /**
     * @param  list<array{product_id: int, product_variant_id: ?int, product_name: string, product_sku: ?string, quantity: int, unit_cost: int, line_total: int, notes: ?string}>  $items
     */
    private function syncItems(WarehouseDocument $document, array $items): void
    {
        foreach ($items as $item) {
            WarehouseDocumentItem::query()->create([
                'warehouse_document_id' => $document->id,
                ...$item,
            ]);
        }
    }

    /**
     * @param  list<array{line_total: int}>  $items
     */
    private function sumLineTotals(array $items): int
    {
        return (int) array_sum(array_column($items, 'line_total'));
    }

    private function generateDocumentNumber(WarehouseDocumentType $type): string
    {
        do {
            $number = $type->numberPrefix().'-'.now()->format('Ymd').'-'.strtoupper(Str::random(4));
        } while (WarehouseDocument::query()->where('document_number', $number)->exists());

        return $number;
    }

    private function nullableString(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : null;

        return $value !== null && $value !== '' ? $value : null;
    }
}
