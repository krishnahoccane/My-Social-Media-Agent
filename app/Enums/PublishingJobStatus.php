<?php

namespace App\Enums;

enum PublishingJobStatus: string
{
    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case Queued = 'queued';
    case PreparingMedia = 'preparing_media';
    case Publishing = 'publishing';
    case AwaitingPlatformProcessing = 'awaiting_platform_processing';
    case Published = 'published';
    case PartiallyPublished = 'partially_published';
    case Failed = 'failed';
    case Cancelled = 'cancelled';
    case Blocked = 'blocked';
    case NeedsReconnection = 'needs_reconnection';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Scheduled => 'Scheduled',
            self::Queued => 'Queued',
            self::PreparingMedia => 'Preparing Media',
            self::Publishing => 'Publishing',
            self::AwaitingPlatformProcessing => 'Awaiting Platform Processing',
            self::Published => 'Published',
            self::PartiallyPublished => 'Partially Published',
            self::Failed => 'Failed',
            self::Cancelled => 'Cancelled',
            self::Blocked => 'Blocked',
            self::NeedsReconnection => 'Needs Reconnection',
        };
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Published, self::Cancelled], true);
    }
}
