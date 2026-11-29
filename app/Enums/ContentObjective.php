<?php

namespace App\Enums;

enum ContentObjective: string
{
    case BrandAwareness = 'brand_awareness';
    case AudienceEngagement = 'audience_engagement';
    case LeadGeneration = 'lead_generation';
    case WebsiteTraffic = 'website_traffic';
    case ProductEducation = 'product_education';
    case SalesConversion = 'sales_conversion';
    case CommunityBuilding = 'community_building';
    case CustomerRetention = 'customer_retention';
    case EventPromotion = 'event_promotion';

    public function label(): string
    {
        return str_replace('_', ' ', $this->value);
    }
}
