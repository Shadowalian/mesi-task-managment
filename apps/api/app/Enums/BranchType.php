<?php

namespace App\Enums;

enum BranchType: string
{
    case Office = 'office';
    case Workshop = 'workshop';

    public function label(): string
    {
        return match ($this) {
            self::Office => 'Office',
            self::Workshop => 'Workshop',
        };
    }
}
