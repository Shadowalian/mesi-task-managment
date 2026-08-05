<?php

namespace App\Enums;

enum DesignRequestStatus: string
{
    case Pending = 'pending';
    case Assigned = 'assigned';
    case InProgress = 'in_progress';
    case SubmittedForReview = 'submitted_for_review';
    case ChangesRequested = 'changes_requested';
    case Approved = 'approved';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Assigned => 'Assigned',
            self::InProgress => 'In Progress',
            self::SubmittedForReview => 'Submitted for Review',
            self::ChangesRequested => 'Changes Requested',
            self::Approved => 'Approved',
            self::Cancelled => 'Cancelled',
        };
    }
}
