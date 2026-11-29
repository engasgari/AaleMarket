<?php

namespace App\Modules\Payments\Enums;

enum PaymentMethodType: string
{
    case Online = 'online';
    case Cash = 'cash';
    case CardTransfer = 'card_transfer';

    public function label(): string
    {
        return match ($this) {
            self::Online => 'آنلاین',
            self::Cash => 'نقدی',
            self::CardTransfer => 'کارت به کارت',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
