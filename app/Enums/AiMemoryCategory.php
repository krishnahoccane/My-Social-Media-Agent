<?php

namespace App\Enums;

enum AiMemoryCategory: string
{
    case BusinessFacts = 'business_facts';
    case BrandPreferences = 'brand_preferences';
    case MarketingObjectives = 'marketing_objectives';
    case CampaignDecisions = 'campaign_decisions';
    case ContentPreferences = 'content_preferences';
    case Restrictions = 'restrictions';
    case UserInstructions = 'user_instructions';
    case LongTermStrategy = 'long_term_strategy';

    public function label(): string
    {
        return match ($this) {
            self::BusinessFacts => 'Business Facts',
            self::BrandPreferences => 'Brand Preferences',
            self::MarketingObjectives => 'Marketing Objectives',
            self::CampaignDecisions => 'Campaign Decisions',
            self::ContentPreferences => 'Content Preferences',
            self::Restrictions => 'Restrictions',
            self::UserInstructions => 'User Instructions',
            self::LongTermStrategy => 'Long-Term Strategy',
        };
    }
}
