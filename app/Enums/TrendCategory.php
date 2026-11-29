<?php

namespace App\Enums;

enum TrendCategory: string
{
    case Industry = 'industry';
    case Content = 'content';
    case HashtagsKeywords = 'hashtags_keywords';
    case AudienceInterests = 'audience_interests';
    case ConsumerBehaviour = 'consumer_behaviour';
    case ProductService = 'product_service';
    case EmergingTech = 'emerging_tech';
    case Competitor = 'competitor';
    case Seasonal = 'seasonal';
    case CulturalEvents = 'cultural_events';

    public function label(): string
    {
        return match ($this) {
            self::Industry => 'Industry Trends',
            self::Content => 'Content Trends',
            self::HashtagsKeywords => 'Hashtags & Keywords',
            self::AudienceInterests => 'Audience Interests',
            self::ConsumerBehaviour => 'Consumer Behaviour',
            self::ProductService => 'Product & Service Trends',
            self::EmergingTech => 'Emerging Technologies',
            self::Competitor => 'Competitor Trends',
            self::Seasonal => 'Seasonal Trends',
            self::CulturalEvents => 'Cultural & Event Opportunities',
        };
    }
}
