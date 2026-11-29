<?php

namespace App\Enums;

enum ContentBatchStatus: string
{
    case Upcoming = 'upcoming';
    case Preparing = 'preparing';
    case AwaitingInitialApproval = 'awaiting_initial_approval';
    case Finalization = 'finalization';
    case Ready = 'ready';
    case Completed = 'completed';
    case NeedsAttention = 'needs_attention';

    public function label(): string
    {
        return match ($this) {
            self::Upcoming => 'upcoming',
            self::Preparing => 'preparing',
            self::AwaitingInitialApproval => 'awaiting initial approval',
            self::Finalization => 'finalization',
            self::Ready => 'ready',
            self::Completed => 'completed',
            self::NeedsAttention => 'needs attention',
        };
    }
}
