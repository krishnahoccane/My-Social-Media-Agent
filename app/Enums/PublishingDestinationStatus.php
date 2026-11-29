<?php

namespace App\Enums;

enum PublishingDestinationStatus: string
{
    case Scheduled = 'scheduled';
    case Queued = 'queued';
    case PreparingMedia = 'preparing_media';
    case Publishing = 'publishing';
    case AwaitingPlatformProcessing = 'awaiting_platform_processing';
    case Published = 'published';
    case Failed = 'failed';
    case Cancelled = 'cancelled';
    case Blocked = 'blocked';
    case NeedsReconnection = 'needs_reconnection';
    case Uncertain = 'uncertain';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Scheduled',
            self::Queued => 'Queued',
            self::PreparingMedia => 'Preparing Media',
            self::Publishing => 'Publishing',
            self::AwaitingPlatformProcessing => 'Awaiting Processing',
            self::Published => 'Published',
            self::Failed => 'Failed',
            self::Cancelled => 'Cancelled',
            self::Blocked => 'Blocked',
            self::NeedsReconnection => 'Needs Reconnection',
            self::Uncertain => 'Uncertain (Manual Check)',
        };
    }

    public function canRetry(): bool
    {
        return in_array($this, [self::Failed, self::NeedsReconnection, self::Blocked], true);
    }
}
