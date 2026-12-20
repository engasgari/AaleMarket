<?php

namespace App\Modules\Inventory\Enums;

enum WarehouseDocumentStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Posted = 'posted';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'پیش‌نویس',
            self::Submitted => 'در انتظار تأیید',
            self::Posted => 'تأیید و اعمال‌شده',
            self::Cancelled => 'لغو شده',
        };
    }

    public function isEditable(): bool
    {
        return $this === self::Draft || $this === self::Submitted;
    }
}
