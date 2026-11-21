<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Transfer = 'transfer';
    case Tunai = 'tunai';

    public function label(): string
    {
        return match ($this) {
            self::Transfer => 'Transfer bank',
            self::Tunai => 'Tunai',
        };
    }
}
