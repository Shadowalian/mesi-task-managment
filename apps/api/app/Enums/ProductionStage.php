<?php

namespace App\Enums;

enum ProductionStage: string
{
    case Waiting = 'waiting';
    case Scheduled = 'scheduled';
    case Printing = 'printing';
    case Cutting = 'cutting';
    case Laminating = 'laminating';
    case Binding = 'binding';
    case Finishing = 'finishing';
    case QualityControl = 'quality_control';
    case Packaging = 'packaging';
    case Completed = 'completed';
    case ReturnedToBranch = 'returned_to_branch';

    public function label(): string
    {
        return match ($this) {
            self::Waiting => 'Waiting',
            self::Scheduled => 'Scheduled',
            self::Printing => 'Printing',
            self::Cutting => 'Cutting',
            self::Laminating => 'Laminating',
            self::Binding => 'Binding',
            self::Finishing => 'Finishing',
            self::QualityControl => 'Quality Control',
            self::Packaging => 'Packaging',
            self::Completed => 'Completed',
            self::ReturnedToBranch => 'Returned to Branch',
        };
    }
}
