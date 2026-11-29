<?php

namespace App\Enums;

enum ApprovalDecisionType: string
{
    case Approved = 'approved';
    case RevisionRequested = 'revision_requested';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Approved => 'Approved',
            self::RevisionRequested => 'Revision Requested',
            self::Rejected => 'Rejected',
        };
    }
}
