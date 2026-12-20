<?php

namespace App\Modules\Admin\Livewire\Attributes;

use App\Modules\Catalog\Models\Attribute;
use App\Modules\Catalog\Services\AttributeService;
use App\Support\Helpers\PersianSlug;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class AttributeForm extends Component
{
    public ?Attribute $attribute = null;

    public string $name = '';

    public string $slug = '';

    public bool $slugManual = false;

    public string $type = 'select';

    public bool $is_filterable = true;

    public int $sort_order = 0;

    /** @var list<array{id: int|null, value: string, sort_order: int}> */
    public array $values = [];

    public function mount(?Attribute $attribute = null): void
    {
        $this->attribute = $attribute;

        if ($attribute) {
            $this->authorize('products.update');
            $attribute->load(['values' => fn ($q) => $q->orderBy('sort_order')->orderBy('id')]);
            $this->name = $attribute->name;
            $this->slug = $attribute->slug;
            $this->slugManual = true;
            $this->type = $attribute->type ?: 'select';
            $this->is_filterable = (bool) $attribute->is_filterable;
            $this->sort_order = (int) $attribute->sort_order;
            $this->values = $attribute->values
                ->map(fn ($value) => [
                    'id' => (int) $value->id,
                    'value' => (string) $value->value,
                    'sort_order' => (int) $value->sort_order,
                ])
                ->values()
                ->all();
        } else {
            $this->authorize('products.create');
            $this->values = [
                ['id' => null, 'value' => '', 'sort_order' => 0],
            ];
        }
    }

    public function updatedName(string $value): void
    {
        if (! $this->slugManual) {
            $this->slug = PersianSlug::make($value);
        }
    }

    public function addValueRow(): void
    {
        $this->values[] = [
            'id' => null,
            'value' => '',
            'sort_order' => count($this->values),
        ];
    }

    public function removeValueRow(int $index): void
    {
        unset($this->values[$index]);
        $this->values = array_values($this->values);
    }

    public function moveValueUp(int $index): void
    {
        if ($index <= 0 || ! isset($this->values[$index])) {
            return;
        }

        $tmp = $this->values[$index - 1];
        $this->values[$index - 1] = $this->values[$index];
        $this->values[$index] = $tmp;
        $this->values = array_values($this->values);
    }

    public function moveValueDown(int $index): void
    {
        if (! isset($this->values[$index + 1])) {
            return;
        }

        $tmp = $this->values[$index + 1];
        $this->values[$index + 1] = $this->values[$index];
        $this->values[$index] = $tmp;
        $this->values = array_values($this->values);
    }

    public function save(AttributeService $attributeService): void
    {
        $this->attribute ? $this->authorize('products.update') : $this->authorize('products.create');

        $attributeId = $this->attribute?->id;

        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'required',
                'string',
                'max:255',
                Rule::unique('attributes', 'slug')->ignore($attributeId),
            ],
            'type' => ['required', 'in:select,text'],
            'is_filterable' => ['boolean'],
            'sort_order' => ['integer'],
            'values' => ['array'],
            'values.*.value' => ['nullable', 'string', 'max:255'],
        ], [], [
            'name' => 'نام ویژگی',
            'slug' => 'نامک',
            'type' => 'نوع',
        ]);

        if ($this->type === 'select') {
            $filled = collect($this->values)->filter(fn ($row) => filled(trim((string) ($row['value'] ?? ''))));
            if ($filled->isEmpty()) {
                $this->addError('values', 'حداقل یک مقدار برای ویژگی انتخابی لازم است.');

                return;
            }
        }

        $payload = [
            'name' => $this->name,
            'slug' => $this->slug,
            'type' => $this->type,
            'is_filterable' => $this->is_filterable,
            'is_variant' => false,
            'sort_order' => $this->sort_order,
        ];

        $valueRows = collect($this->values)
            ->values()
            ->map(fn ($row, $index) => [
                'id' => $row['id'] ?? null,
                'value' => trim((string) ($row['value'] ?? '')),
                'sort_order' => $index,
            ])
            ->all();

        if ($this->attribute) {
            $attributeService->update($this->attribute, $payload, $valueRows);
            session()->flash('status', 'ویژگی به‌روزرسانی شد.');
            $this->redirect(route('admin.attributes.edit', $this->attribute), navigate: true);

            return;
        }

        $attribute = $attributeService->create($payload, $valueRows);
        session()->flash('status', 'ویژگی ایجاد شد.');
        $this->redirect(route('admin.attributes.edit', $attribute), navigate: true);
    }

    public function render(): View
    {
        return view('livewire.admin.attributes.attribute-form')
            ->title($this->attribute ? 'ویرایش ویژگی' : 'ویژگی جدید');
    }
}
