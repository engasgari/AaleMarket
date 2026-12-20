<?php

namespace Tests\Unit;

use App\Modules\Catalog\Models\Product;
use App\Modules\Inventory\Enums\WarehouseDocumentStatus;
use App\Modules\Inventory\Enums\WarehouseDocumentType;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Inventory\Services\InventoryService;
use App\Modules\Inventory\Services\WarehouseDocumentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class WarehouseDocumentServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_unapprove_reverses_stock_and_allows_edit_and_resubmit(): void
    {
        $warehouse = Warehouse::query()->create([
            'name' => 'انبار تست',
            'code' => 'TEST',
            'is_active' => true,
            'is_default' => true,
        ]);

        $product = Product::query()->create([
            'name' => 'محصول تست',
            'slug' => 'product-test-doc',
            'sku' => 'SKU-DOC-1',
            'selling_price' => 100000,
            'status' => 'published',
        ]);

        $documents = app(WarehouseDocumentService::class);
        $inventory = app(InventoryService::class);

        $document = $documents->createDraft(WarehouseDocumentType::PurchaseIn, [
            'warehouse_id' => $warehouse->id,
            'document_date' => now()->toDateString(),
            'items' => [
                ['product_id' => $product->id, 'quantity' => 5, 'unit_cost' => 1000],
            ],
        ]);

        $document = $documents->submit($document);
        $document = $documents->approve($document, null, false);

        $this->assertSame(5, $inventory->availableQuantity($product->id, null, $warehouse->id));
        $this->assertTrue($document->isPosted());

        $document = $documents->unapprove($document);

        $this->assertSame(WarehouseDocumentStatus::Draft, $document->status);
        $this->assertTrue($document->isEditable());
        $this->assertSame(0, $inventory->availableQuantity($product->id, null, $warehouse->id));

        $document = $documents->updateEditable($document, [
            'warehouse_id' => $warehouse->id,
            'document_date' => now()->toDateString(),
            'items' => [
                ['product_id' => $product->id, 'quantity' => 3, 'unit_cost' => 1000],
            ],
        ]);
        $document = $documents->submit($document);
        $document = $documents->approve($document, null, false);

        $this->assertTrue($document->isPosted());
        $this->assertSame(3, $inventory->availableQuantity($product->id, null, $warehouse->id));
    }

    public function test_unapprove_fails_when_received_stock_is_no_longer_available(): void
    {
        $warehouse = Warehouse::query()->create([
            'name' => 'انبار تست',
            'code' => 'TEST',
            'is_active' => true,
            'is_default' => true,
        ]);

        $product = Product::query()->create([
            'name' => 'محصول تست',
            'slug' => 'product-test-doc-2',
            'sku' => 'SKU-DOC-2',
            'selling_price' => 100000,
            'status' => 'published',
        ]);

        $documents = app(WarehouseDocumentService::class);
        $inventory = app(InventoryService::class);

        $document = $documents->createDraft(WarehouseDocumentType::PurchaseIn, [
            'warehouse_id' => $warehouse->id,
            'document_date' => now()->toDateString(),
            'items' => [
                ['product_id' => $product->id, 'quantity' => 4, 'unit_cost' => 1000],
            ],
        ]);
        $document = $documents->approve($documents->submit($document), null, false);
        $inventory->stockOut($warehouse->id, $product->id, 4);

        $this->expectException(ValidationException::class);
        $documents->unapprove($document);
    }
}
