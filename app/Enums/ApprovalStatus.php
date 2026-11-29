<?php

namespace App\Enums;

enum ApprovalStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case InReview = 'in_review';
    case RevisionRequested = 'revision_requested';
    case Resubmitted = 'resubmitted';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Withdrawn = 'withdrawn';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Submitted => 'Submitted',
            self::InReview => 'In Review',
            self::RevisionRequested => 'Revision Requested',
            self::Resubmitted => 'Resubmitted',
            self::Approved => 'Approved',
            self::Rejected => 'Rejected',
            self::Withdrawn => 'Withdrawn',
            self::Expired => 'Expired',
        };
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Approved, self::Rejected, self::Withdrawn, self::Expired], true);
    }

    public function isActiveReview(): bool
    {
        return in_array($this, [self::Submitted, self::InReview, self::Resubmitted], true);
    }

    public function canTransitionTo(self $target): bool
    {
        return match ($this) {
            self::Draft => in_array($target, [self::Submitted, self::Withdrawn], true),
            self::Submitted => in_array($target, [self::InReview, self::RevisionRequested, self::Approved, self::Rejected, self::Withdrawn, self::Expired], true),
            self::InReview => in_array($target, [self::RevisionRequested, self::Approved, self::Rejected, self::Withdrawn, self::Expired], true),
            self::RevisionRequested => in_array($target, [self::Resubmitted, self::Withdrawn, self::Expired], true),
            self::Resubmitted => in_array($target, [self::InReview, self::RevisionRequested, self::Approved, self::Rejected, self::Withdrawn, self::Expired], true),
            self::Approved, self::Rejected, self::Withdrawn, self::Expired => false,
        };
    }
}
