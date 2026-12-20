<?php

namespace App\Modules\Categories\Models;

use App\Modules\Catalog\Models\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Category extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'parent_id',
        'name',
        'slug',
        'description',
        'image_path',
        'is_active',
        'sort_order',
        'seo_title',
        'seo_description',
    ];

    protected function casts(): array
    {
        return [
            'parent_id' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_categories')
            ->withPivot('is_primary');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function imageUrl(): ?string
    {
        if (! $this->image_path) {
            return null;
        }

        if (str_starts_with($this->image_path, 'http://') || str_starts_with($this->image_path, 'https://')) {
            return $this->image_path;
        }

        return '/storage/'.ltrim($this->image_path, '/');
    }

    /**
     * Font Awesome icon class for menus (without the "fa-solid" prefix).
     */
    public function menuIcon(): string
    {
        $haystack = mb_strtolower($this->slug.' '.$this->name);

        return match (true) {
            str_contains($haystack, 'cctv') || str_contains($this->name, 'دوربین') => 'fa-video',
            str_contains($haystack, 'shabake') || str_contains($this->name, 'شبکه') => 'fa-network-wired',
            str_contains($haystack, 'houshmand') || str_contains($this->name, 'هوشمند') => 'fa-house-signal',
            str_contains($haystack, 'ups') || str_contains($this->name, 'برق') => 'fa-bolt',
            str_contains($haystack, 'cable') || str_contains($this->name, 'کابل') => 'fa-plug',
            default => 'fa-folder',
        };
    }
}