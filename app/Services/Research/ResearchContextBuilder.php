<?php

namespace App\Services\Research;

use App\Models\Brand;
use App\Models\Organization;

class ResearchContextBuilder
{
    public function build(Organization $organization, Brand $brand): string
    {
        if ($brand->organization_id !== $organization->id) {
            throw new \InvalidArgumentException('Brand does not belong to the active organization.');
        }

        $products = $brand->products()->where('is_active', true)->limit(10)->pluck('name')->implode(', ');
        $restricted = ! empty($brand->restricted_topics) ? implode(', ', $brand->restricted_topics) : 'None';

        return implode("\n", array_filter([
            "Organization: {$organization->name}",
            "Brand: {$brand->name} (ID #{$brand->id})",
            'Industry: ' . ($brand->industry ?: 'General'),
            'Website: ' . ($brand->website ?: 'Not provided'),
            "Timezone: {$brand->timezone}",
            $brand->business_overview ? "Business Overview: {$brand->business_overview}" : null,
            $brand->target_audience ? "Target Audience: {$brand->target_audience}" : null,
            $brand->marketing_objectives ? "Marketing Objectives: {$brand->marketing_objectives}" : null,
            $products !== '' ? "Active Products/Services: {$products}" : null,
            "Restricted Topics (Avoid): {$restricted}",
        ]));
    }
}
