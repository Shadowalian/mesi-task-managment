<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Pending = 'pending';
    case Cleared = 'cleared';
    case Bounced = 'bounced';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Cleared => 'Cleared',
            self::Bounced => 'Bounced',
            self::Refunded => 'Refunded',
        };
    }
}
