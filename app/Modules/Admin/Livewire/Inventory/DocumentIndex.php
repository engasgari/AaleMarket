<?php

namespace App\Modules\Admin\Livewire\Inventory;

use App\Modules\Inventory\Enums\WarehouseDocumentStatus;
use App\Modules\Inventory\Enums\WarehouseDocumentType;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Inventory\Models\WarehouseDocument;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
#[Title('اسناد انبار')]
class DocumentIndex extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: '')]
    public string $docType = '';

    #[Url(except: '')]
    public ?int $warehouseId = null;

    public function mount(): void
    {
        $this->authorize('inventory.view');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedDocType(): void
    {
        $this->resetPage();
    }

    public function updatedWarehouseId(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $documents = WarehouseDocument::query()
            ->with(['warehouse', 'destinationWarehouse', 'creator'])
            ->withCount('items')
            ->when($this->search !== '', function ($q) {
                $like = '%'.$this->search.'%';
                $q->where(function ($inner) use ($like) {
                    $inner->where('document_number', 'like', $like)
                        ->orWhere('supplier_name', 'like', $like)
                        ->orWhere('reference_number', 'like', $like);
                });
            })
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->when($this->docType !== '', fn ($q) => $q->where('type', $this->docType))
            ->when($this->warehouseId, function ($q) {
                $q->where(function ($inner) {
                    $inner->where('warehouse_id', $this->warehouseId)
                        ->orWhere('destination_warehouse_id', $this->warehouseId);
                });
            })
            ->latest('id')
            ->paginate(20);

        return view('livewire.admin.inventory.document-index', [
            'documents' => $documents,
            'warehouses' => Warehouse::query()->orderBy('name')->get(['id', 'name']),
            'statuses' => WarehouseDocumentStatus::cases(),
            'types' => WarehouseDocumentType::cases(),
        ]);
    }
}
