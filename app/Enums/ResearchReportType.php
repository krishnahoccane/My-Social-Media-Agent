<?php

namespace App\Enums;

enum ResearchReportType: string
{
    case DailyTrend = 'daily_trend';
    case WeeklyIndustry = 'weekly_industry';
    case CompetitorAnalysis = 'competitor_analysis';
    case BrandOpportunity = 'brand_opportunity';
    case SeasonalOpportunity = 'seasonal_opportunity';
    case Custom = 'custom';

    public function label(): string
    {
        return match ($this) {
            self::DailyTrend => 'Daily Trend Report',
            self::WeeklyIndustry => 'Weekly Industry Report',
            self::CompetitorAnalysis => 'Competitor Analysis',
            self::BrandOpportunity => 'Brand Opportunity Report',
            self::SeasonalOpportunity => 'Seasonal Opportunity Report',
            self::Custom => 'Custom Research Report',
        };
    }
}
