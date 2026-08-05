<?php

namespace App\Enums;

enum MachineStatus: string
{
    case Idle = 'idle';
    case Running = 'running';
    case Maintenance = 'maintenance';
    case Offline = 'offline';

    public function label(): string
    {
        return match ($this) {
            self::Idle => 'Idle',
            self::Running => 'Running',
            self::Maintenance => 'Maintenance',
            self::Offline => 'Offline',
        };
    }
}
