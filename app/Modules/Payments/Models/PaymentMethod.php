<?php

namespace App\Modules\Payments\Models;

use App\Modules\Payments\Enums\PaymentMethodType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PaymentMethod extends Model
{
    protected $fillable = [
        'name',
        'code',
        'type',
        'description',
        'is_active',
        'sort_order',
        'bank_name',
        'account_holder',
        'card_number',
        'account_number',
        'sheba',
        'finance_phone',
        'instructions',
    ];

    protected function casts(): array
    {
        return [
            'type' => PaymentMethodType::class,
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function isOnline(): bool
    {
        return $this->type === PaymentMethodType::Online;
    }

    public function isCash(): bool
    {
        return $this->type === PaymentMethodType::Cash;
    }

    public function isCardTransfer(): bool
    {
        return $this->type === PaymentMethodType::CardTransfer;
    }

    public function typeLabel(): string
    {
        return $this->type?->label() ?? (string) $this->getRawOriginal('type');
    }
}
