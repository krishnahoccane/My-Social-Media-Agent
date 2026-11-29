<?php

namespace App\Services\Activity;

use App\Models\ActivityLog;
use App\Models\Brand;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class ActivityLogger
{
    /**
     * @param  array<string, mixed>  $properties
     */
    public function log(
        Organization|int $organization,
        string $action,
        string $description,
        ?User $user = null,
        Brand|int|null $brand = null,
        ?Model $subject = null,
        array $properties = []
    ): ActivityLog {
        $organizationId = $organization instanceof Organization ? $organization->id : $organization;
        $brandId = $brand instanceof Brand ? $brand->id : $brand;

        return ActivityLog::create([
            'organization_id' => $organizationId,
            'brand_id' => $brandId,
            'user_id' => $user?->id,
            'action' => $action,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'description' => $description,
            'properties' => $properties ?: null,
            'created_at' => now(),
        ]);
    }
}
