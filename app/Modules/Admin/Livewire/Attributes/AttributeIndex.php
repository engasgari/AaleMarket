<?php

namespace App\Modules\Admin\Livewire\Attributes;

use App\Modules\Catalog\Models\Attribute;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
#[Title('مشخصات فنی')]
class AttributeIndex extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    public function mount(): void
    {
        $this->authorize('products.view');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function delete(int $attributeId): void
    {
        $this->authorize('products.update');

        $attribute = Attribute::query()->findOrFail($attributeId);
        $attribute->delete();

        session()->flash('status', 'ویژگی حذف شد.');
    }

    public function render(): View
    {
        $items = Attribute::query()
            ->withCount(['values', 'productAttributes'])
            ->when($this->search !== '', fn ($q) => $q->where('name', 'like', '%'.$this->search.'%'))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(20);

        return view('livewire.admin.attributes.attribute-index', [
            'items' => $items,
        ]);
    }
}
