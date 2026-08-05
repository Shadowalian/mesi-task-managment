<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Draft = 'draft';
    case Quotation = 'quotation';
    case PendingPayment = 'pending_payment';
    case Confirmed = 'confirmed';
    case WaitingDesign = 'waiting_design';
    case Designing = 'designing';
    case RevisionRequested = 'revision_requested';
    case DesignApproved = 'design_approved';
    case WaitingProduction = 'waiting_production';
    case Printing = 'printing';
    case Finishing = 'finishing';
    case QualityCheck = 'quality_check';
    case Packaging = 'packaging';
    case ReadyForPickup = 'ready_for_pickup';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Quotation => 'Quotation',
            self::PendingPayment => 'Pending Payment',
            self::Confirmed => 'Confirmed',
            self::WaitingDesign => 'Waiting Design',
            self::Designing => 'Designing',
            self::RevisionRequested => 'Revision Requested',
            self::DesignApproved => 'Design Approved',
            self::WaitingProduction => 'Waiting Production',
            self::Printing => 'Printing',
            self::Finishing => 'Finishing',
            self::QualityCheck => 'Quality Check',
            self::Packaging => 'Packaging',
            self::ReadyForPickup => 'Ready for Pickup',
            self::Delivered => 'Delivered',
            self::Cancelled => 'Cancelled',
            self::Completed => 'Completed',
        };
    }
}
