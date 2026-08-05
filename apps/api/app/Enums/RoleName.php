<?php

namespace App\Enums;

enum RoleName: string
{
    case SuperAdmin = 'super_admin';
    case Manager = 'manager';
    case BranchReceptionist = 'branch_receptionist';
    case Designer = 'designer';
    case WorkshopReceptionist = 'workshop_receptionist';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::Manager => 'Manager',
            self::BranchReceptionist => 'Branch Receptionist',
            self::Designer => 'Designer',
            self::WorkshopReceptionist => 'Workshop Receptionist',
        };
    }
}
