<?php

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Models\Attribute;
use App\Modules\Catalog\Models\AttributeValue;
use App\Support\Helpers\PersianSlug;
use Illuminate\Support\Facades\DB;

class AttributeService
{
    /**
     * @param  array<string, mixed>  $data
     * @param  list<array{id?: int|null, value: string, sort_order?: int}>  $values
     */
    public function create(array $data, array $values = []): Attribute
    {
        return DB::transaction(function () use ($data, $values) {
            $data['slug'] = $this->ensureUniqueSlug($data['slug'] ?? PersianSlug::make($data['name']));
            $data['type'] = $data['type'] ?? 'select';
            $data['is_filterable'] = (bool) ($data['is_filterable'] ?? false);
            $data['is_variant'] = (bool) ($data['is_variant'] ?? false);
            $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

            /** @var Attribute $attribute */
            $attribute = Attribute::query()->create($data);
            $this->syncValues($attribute, $values);

            return $attribute->fresh(['values']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<array{id?: int|null, value: string, sort_order?: int}>  $values
     */
    public function update(Attribute $attribute, array $data, array $values = []): Attribute
    {
        return DB::transaction(function () use ($attribute, $data, $values) {
            if (! empty($data['slug'])) {
                $data['slug'] = $this->ensureUniqueSlug($data['slug'], $attribute->id);
            }

            $attribute->update([
                'name' => $data['name'],
                'slug' => $data['slug'] ?? $attribute->slug,
                'type' => $data['type'] ?? $attribute->type,
                'is_filterable' => (bool) ($data['is_filterable'] ?? false),
                'is_variant' => (bool) ($data['is_variant'] ?? false),
                'sort_order' => (int) ($data['sort_order'] ?? 0),
            ]);

            $this->syncValues($attribute, $values);

            return $attribute->fresh(['values']);
        });
    }

    /**
     * @param  list<array{id?: int|null, value: string, sort_order?: int}>  $values
     */
    protected function syncValues(Attribute $attribute, array $values): void
    {
        if (($attribute->type ?? 'select') === 'text') {
            $attribute->values()->delete();

            return;
        }

        $keepIds = [];

        foreach (array_values($values) as $index => $row) {
            $label = trim((string) ($row['value'] ?? ''));
            if ($label === '') {
                continue;
            }

            $valueId = isset($row['id']) && $row['id'] ? (int) $row['id'] : null;
            $slug = $this->ensureUniqueValueSlug($attribute->id, PersianSlug::make($label), $valueId);
            $sortOrder = array_key_exists('sort_order', $row) ? (int) $row['sort_order'] : $index;

            if ($valueId) {
                $existing = AttributeValue::query()
                    ->where('attribute_id', $attribute->id)
                    ->where('id', $valueId)
                    ->first();

                if ($existing) {
                    $existing->update([
                        'value' => $label,
                        'slug' => $slug,
                        'sort_order' => $sortOrder,
                    ]);
                    $keepIds[] = $existing->id;

                    continue;
                }
            }

            $created = AttributeValue::query()->create([
                'attribute_id' => $attribute->id,
                'value' => $label,
                'slug' => $slug,
                'sort_order' => $sortOrder,
            ]);
            $keepIds[] = $created->id;
        }

        AttributeValue::query()
            ->where('attribute_id', $attribute->id)
            ->when($keepIds !== [], fn ($q) => $q->whereNotIn('id', $keepIds), fn ($q) => $q)
            ->delete();
    }

    protected function ensureUniqueSlug(string $slug, ?int $exceptId = null): string
    {
        $base = PersianSlug::make($slug) ?: 'attribute';
        $candidate = $base;
        $i = 1;

        while (
            Attribute::query()
                ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
                ->where('slug', $candidate)
                ->exists()
        ) {
            $candidate = $base.'-'.$i;
            $i++;
        }

        return $candidate;
    }

    protected function ensureUniqueValueSlug(int $attributeId, string $slug, ?int $exceptId = null): string
    {
        $base = PersianSlug::make($slug) ?: 'value';
        $candidate = $base;
        $i = 1;

        while (
            AttributeValue::query()
                ->where('attribute_id', $attributeId)
                ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
                ->where('slug', $candidate)
                ->exists()
        ) {
            $candidate = $base.'-'.$i;
            $i++;
        }

        return $candidate;
    }
}
