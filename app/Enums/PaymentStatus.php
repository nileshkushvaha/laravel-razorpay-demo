<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Created = 'created';
    case Failed = 'failed';
    case Paid = 'paid';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Created => 'Waiting for confirmation',
            self::Failed => 'Payment failed',
            self::Paid => 'Paid',
            self::Refunded => 'Refunded',
        };
    }
}
