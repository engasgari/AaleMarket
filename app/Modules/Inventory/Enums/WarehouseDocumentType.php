<?php

namespace App\Modules\Inventory\Enums;

enum WarehouseDocumentType: string
{
    case PurchaseIn = 'purchase_in';
    case StockOut = 'stock_out';
    case Transfer = 'transfer';

    public function label(): string
    {
        return match ($this) {
            self::PurchaseIn => 'ورود (خرید)',
            self::StockOut => 'خروج',
            self::Transfer => 'انتقال بین انبارها',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::PurchaseIn => 'ورود',
            self::StockOut => 'خروج',
            self::Transfer => 'انتقال',
        };
    }

    public function numberPrefix(): string
    {
        return match ($this) {
            self::PurchaseIn => 'WH-IN',
            self::StockOut => 'WH-OUT',
            self::Transfer => 'WH-TR',
        };
    }

    public function increasesStock(): bool
    {
        return $this === self::PurchaseIn;
    }

    public function decreasesStock(): bool
    {
        return $this === self::StockOut;
    }

    public function isTransfer(): bool
    {
        return $this === self::Transfer;
    }
}
