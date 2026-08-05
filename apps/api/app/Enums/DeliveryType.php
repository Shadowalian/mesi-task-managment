<?php

namespace App\Enums;

enum DeliveryType: string
{
    case BranchReturn = 'branch_return';
    case CustomerDelivery = 'customer_delivery';
    case CustomerPickup = 'customer_pickup';

    public function label(): string
    {
        return match ($this) {
            self::BranchReturn => 'Branch Return',
            self::CustomerDelivery => 'Customer Delivery',
            self::CustomerPickup => 'Customer Pickup',
        };
    }
}
