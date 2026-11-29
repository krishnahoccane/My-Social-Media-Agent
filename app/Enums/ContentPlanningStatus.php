<?php

namespace App\Enums;

enum ContentPlanningStatus: string
{
    case Idea = 'idea';
    case Planned = 'planned';
    case BriefReady = 'brief_ready';
    case InProduction = 'in_production';
    case ReadyForReview = 'ready_for_review';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Idea => 'idea',
            self::Planned => 'planned',
            self::BriefReady => 'brief ready',
            self::InProduction => 'in production',
            self::ReadyForReview => 'ready for review',
            self::Archived => 'archived',
        };
    }
}
