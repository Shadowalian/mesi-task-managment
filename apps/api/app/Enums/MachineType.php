<?php

namespace App\Enums;

enum MachineType: string
{
    case Printer = 'printer';
    case Cutter = 'cutter';
    case Laminator = 'laminator';
    case Binder = 'binder';
    case Finisher = 'finisher';
    case Packager = 'packager';

    public function label(): string
    {
        return match ($this) {
            self::Printer => 'Printer',
            self::Cutter => 'Cutter',
            self::Laminator => 'Laminator',
            self::Binder => 'Binder',
            self::Finisher => 'Finisher',
            self::Packager => 'Packager',
        };
    }
}
