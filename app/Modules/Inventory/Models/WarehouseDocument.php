<?php

namespace App\Modules\Inventory\Models;

use App\Models\User;
use App\Modules\Inventory\Enums\WarehouseDocumentStatus;
use App\Modules\Inventory\Enums\WarehouseDocumentType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WarehouseDocument extends Model
{
    protected $fillable = [
        'document_number',
        'type',
        'status',
        'warehouse_id',
        'destination_warehouse_id',
        'supplier_name',
        'reference_number',
        'document_date',
        'total_amount',
        'notes',
        'created_by',
        'submitted_by',
        'submitted_at',
        'posted_by',
        'posted_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => WarehouseDocumentType::class,
            'status' => WarehouseDocumentStatus::class,
            'warehouse_id' => 'integer',
            'destination_warehouse_id' => 'integer',
            'document_date' => 'date',
            'total_amount' => 'integer',
            'created_by' => 'integer',
            'submitted_by' => 'integer',
            'submitted_at' => 'datetime',
            'posted_by' => 'integer',
            'posted_at' => 'datetime',
        ];
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function destinationWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'destination_warehouse_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(WarehouseDocumentItem::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function poster(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    public function isDraft(): bool
    {
        return $this->status === WarehouseDocumentStatus::Draft;
    }

    public function isSubmitted(): bool
    {
        return $this->status === WarehouseDocumentStatus::Submitted;
    }

    public function isPosted(): bool
    {
        return $this->status === WarehouseDocumentStatus::Posted;
    }

    public function isEditable(): bool
    {
        return $this->status?->isEditable() ?? false;
    }

    public function canApprove(): bool
    {
        return $this->status === WarehouseDocumentStatus::Submitted;
    }

    public function canUnapprove(): bool
    {
        return $this->status === WarehouseDocumentStatus::Posted;
    }
}
